<?php

namespace App\Tests\Controller;

use App\Entity\ForumSection;
use App\Entity\Post;
use App\Entity\Topic;
use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Matrice des accès (Refactor H — sécurité) :
 * vérifie que chaque zone est protégée conformément à
 * config/packages/security.yaml et aux attributs #[IsGranted] des contrôleurs.
 *
 * Règles couvertes :
 *  - /forum (index/hub)      : public en lecture (Refactor J), création de sujet réservée
 *  - /forum/section/{slug}   : public (lecture), pagination réservée aux membres
 *  - /forum/topic/{id}       : public (lecture), pagination réservée aux membres
 *  - répondre à un sujet      : compte obligatoire (IS_AUTHENTICATED_FULLY) + jeton CSRF
 *  - /dashboard, /admin       : ROLE_ADMIN
 *  - /superadmin              : ROLE_SUPER_ADMIN
 */
class AccessControlTest extends WebTestCase
{
    protected function tearDown(): void
    {
        $this->cleanForumData();
        parent::tearDown();
    }

    // ---- Forum : lecture publique, écriture soumise à un compte ----

    public function testGuestCanReadForumIndex(): void
    {
        $client = static::createClient();
        $client->request('GET', '/forum');

        // Refactor J : le hub est public en lecture (mode teaser),
        // avec un CTA invitant à créer un compte.
        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString('Créer un compte', $client->getResponse()->getContent());
    }

    public function testGuestPostingToForumIndexIsRedirectedToRegister(): void
    {
        $client = static::createClient();
        $client->request('POST', '/forum', [
            'topic' => ['title' => 'Sujet anonyme', 'content' => 'Contenu', 'section' => null],
        ]);

        // Création de sujet réservée : l'invité est renvoyé vers l'inscription.
        $this->assertResponseRedirects('/auth/register');
        $this->assertSame(0, static::getContainer()->get('doctrine')->getRepository(Topic::class)->count([]));
    }

    public function testGuestCannotPaginateTopicBeyondPageOne(): void
    {
        $client = static::createClient();
        $topic = $this->createTopic($this->createSection(), $this->createUser());

        $client->request('GET', '/forum/topic/' . $topic->getId(), ['page' => 2]);

        // Refactor J : mode visiteur → renvoi vers la page 1 du sujet.
        $this->assertResponseRedirects('/forum/topic/' . $topic->getId());
    }

    public function testGuestCannotPaginateSectionBeyondPageOne(): void
    {
        $client = static::createClient();
        $section = $this->createSection();

        $client->request('GET', '/forum/section/' . $section->getSlug(), ['page' => 2]);

        $this->assertResponseRedirects('/forum/section/' . $section->getSlug());
    }

    public function testGuestCanReadAForumSection(): void
    {
        $client = static::createClient();
        $section = $this->createSection();
        $this->createTopic($section, $this->createUser());

        $client->request('GET', '/forum/section/' . $section->getSlug());

        $this->assertResponseIsSuccessful();
    }

    public function testGuestCanReadATopic(): void
    {
        $client = static::createClient();
        $author = $this->createUser();
        $topic = $this->createTopic($this->createSection(), $author);
        $this->createPost($topic, $author);

        $client->request('GET', '/forum/topic/' . $topic->getId());

        $this->assertResponseIsSuccessful();
    }

    public function testGuestCannotReplyToATopic(): void
    {
        $client = static::createClient();
        $topic = $this->createTopic($this->createSection(), $this->createUser());

        $client->request('POST', '/forum/topic/' . $topic->getId() . '/post', [
            'content' => 'Tentative de réponse anonyme.',
        ]);

        // Redirection vers la connexion, et aucune réponse enregistrée.
        $this->assertResponseRedirects();
        $this->assertSame(0, $this->postRepository()->count([]));
    }

    public function testAuthenticatedUserCanReplyToATopic(): void
    {
        $client = static::createClient();
        $topic = $this->createTopic($this->createSection(), $this->createUser());
        $client->loginUser($this->createUser());

        // Refactor J : le formulaire de réponse exige un jeton CSRF —
        // on le récupère sur la page du sujet avant de poster.
        $client->request('GET', '/forum/topic/' . $topic->getId());
        $token = $client->getCrawler()->filter('input[name="_token"]')->attr('value');
        $this->assertNotEmpty($token, 'Le jeton CSRF doit être présent dans le formulaire de réponse.');

        $client->request('POST', '/forum/topic/' . $topic->getId() . '/post', [
            '_token' => $token,
            'content' => 'Réponse d’un membre connecté.',
        ]);

        $this->assertResponseRedirects('/forum/topic/' . $topic->getId());
        $this->assertSame(1, $this->postRepository()->count([]));
    }

    public function testReplyWithoutCsrfTokenIsRejected(): void
    {
        $client = static::createClient();
        $topic = $this->createTopic($this->createSection(), $this->createUser());
        $client->loginUser($this->createUser());

        // Refactor J : même connecté, un POST sans jeton CSRF est refusé.
        $client->request('POST', '/forum/topic/' . $topic->getId() . '/post', [
            'content' => 'Réponse sans jeton CSRF.',
        ]);

        $this->assertResponseRedirects('/forum/topic/' . $topic->getId());
        $this->assertSame(0, $this->postRepository()->count([]));
    }

    // ---- Zones d'administration ----

    public function testGuestIsRedirectedFromDashboard(): void
    {
        $client = static::createClient();
        $client->request('GET', '/dashboard');

        $this->assertResponseRedirects();
    }

    public function testRegularUserGets403OnDashboard(): void
    {
        $client = static::createClient();
        $client->loginUser($this->createUser(['ROLE_USER']));

        $client->request('GET', '/dashboard');

        $this->assertResponseStatusCodeSame(403);
    }

    public function testRegularUserGets403OnSuperAdminArea(): void
    {
        $client = static::createClient();
        $client->loginUser($this->createUser(['ROLE_USER']));

        $client->request('GET', '/superadmin/create-admin');

        $this->assertResponseStatusCodeSame(403);
    }

    public function testSuperAdminCanAccessSuperAdminArea(): void
    {
        $client = static::createClient();
        $client->loginUser($this->createUser(['ROLE_SUPER_ADMIN']));

        $client->request('GET', '/superadmin/create-admin');

        $this->assertResponseIsSuccessful();
    }

    // ---- Helpers ----

    private function createUser(array $roles = ['ROLE_USER']): User
    {
        $user = new User();
        $user->setEmail('access_' . uniqid() . '@example.com');
        $user->setUsername('membre_' . uniqid());
        $user->setRoles($roles);
        $user->setPassword('inutilisé — loginUser court-circuite le firewall');

        $em = static::getContainer()->get('doctrine')->getManager();
        $em->persist($user);
        $em->flush();

        return $user;
    }

    private function createSection(): ForumSection
    {
        $section = new ForumSection();
        $section->setTitle('Section de test');
        $section->setSlug('section-test-' . uniqid());
        $section->setDescription('Section créée pour les tests fonctionnels.');
        $section->setType('general');
        $section->setIsVisible(true);
        $section->setIsActive(true);
        $section->setCreatedAt(new \DateTimeImmutable());

        $em = static::getContainer()->get('doctrine')->getManager();
        $em->persist($section);
        $em->flush();

        return $section;
    }

    private function createTopic(ForumSection $section, User $author): Topic
    {
        $topic = new Topic();
        $topic->setTitle('Sujet de test');
        $topic->setContent('Contenu du sujet de test.');
        $topic->setAuthor($author);
        $topic->setSection($section);
        $topic->setCreatedAt(new \DateTimeImmutable());
        $topic->setIsPinned(false);
        $topic->setIsQuarantined(false);
        $topic->setViewCount(0);

        $em = static::getContainer()->get('doctrine')->getManager();
        $em->persist($topic);
        $em->flush();

        return $topic;
    }

    private function createPost(Topic $topic, User $author): Post
    {
        $post = new Post();
        $post->setContent('Message de test.');
        $post->setUser($author);
        $post->setTopic($topic);
        $post->setIsEdited(false);

        $em = static::getContainer()->get('doctrine')->getManager();
        $em->persist($post);
        $em->flush();

        return $post;
    }

    private function postRepository(): \Doctrine\ORM\EntityRepository
    {
        return static::getContainer()->get('doctrine')->getRepository(Post::class);
    }

    private function cleanForumData(): void
    {
        $em = static::getContainer()->get('doctrine')->getManager();
        $em->createQuery('DELETE FROM App\Entity\Post')->execute();
        $em->createQuery('DELETE FROM App\Entity\Topic')->execute();
        $em->createQuery('DELETE FROM App\Entity\ForumSection')->execute();
        $em->flush();
    }
}