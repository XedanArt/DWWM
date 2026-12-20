<?php

namespace App\Tests\Controller;

use App\Entity\ForumSection;
use App\Entity\Post;
use App\Entity\Topic;
use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Tests fonctionnels du forum :
 * index public en lecture (Refactor J), affichage d'une section (avec
 * le compteur de réponses préchargé — item 13), 404 sur section
 * inexistante, page des règles publique.
 */
class ForumTest extends WebTestCase
{
    protected function tearDown(): void
    {
        $this->cleanForumData();
        parent::tearDown();
    }

    public function testForumIndexIsPublicForGuests(): void
    {
        $client = static::createClient();
        $client->request('GET', '/forum');

        // Refactor J : le hub est désormais public en lecture (teaser).
        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString('Créer un compte', $client->getResponse()->getContent());
    }

    public function testForumIndexIsAccessibleForAuthenticatedUser(): void
    {
        $client = static::createClient();
        $client->loginUser($this->createUser());

        $client->request('GET', '/forum');

        $this->assertResponseIsSuccessful();
    }

    public function testSectionShowsTopicsWithReplyCount(): void
    {
        $client = static::createClient();
        $author = $this->createUser();
        $client->loginUser($author);

        $section = $this->createSection();
        $topic = $this->createTopic($section, $author);
        $this->createPost($topic, $author);
        $this->createPost($topic, $author);

        $client->request('GET', '/forum/section/' . $section->getSlug());

        $this->assertResponseIsSuccessful();
        // Le compteur de réponses est préchargé par le repository (pas de requête N+1).
        $this->assertStringContainsString('2 réponses', $client->getResponse()->getContent());
    }

    public function testSectionSearchFiltersTopicsByTitle(): void
    {
        $client = static::createClient();
        $author = $this->createUser();
        $client->loginUser($author);

        $section = $this->createSection();
        $this->createTopicWithTitle($section, $author, 'Sujet alpha unique');
        $this->createTopicWithTitle($section, $author, 'Sujet beta distinct');

        // Recherche insensible à la casse (?q=...).
        $client->request('GET', '/forum/section/' . $section->getSlug(), ['q' => 'ALPHA']);

        $this->assertResponseIsSuccessful();
        $content = $client->getResponse()->getContent();
        $this->assertStringContainsString('Sujet alpha unique', $content);
        $this->assertStringNotContainsString('Sujet beta distinct', $content);

        // Sans filtre, les deux topics sont visibles.
        $client->request('GET', '/forum/section/' . $section->getSlug());
        $content = $client->getResponse()->getContent();
        $this->assertStringContainsString('Sujet alpha unique', $content);
        $this->assertStringContainsString('Sujet beta distinct', $content);
    }

    public function testUnknownSectionReturns404(): void
    {
        $client = static::createClient();
        $client->loginUser($this->createUser());

        $client->request('GET', '/forum/section/section-qui-n-existe-pas');

        $this->assertResponseStatusCodeSame(404);
    }

    public function testRulesPageIsPublic(): void
    {
        $client = static::createClient();
        $client->request('GET', '/forum/rules');

        $this->assertResponseIsSuccessful();
    }

    // ---- Helpers ----

    private function createUser(): User
    {
        $user = new User();
        $user->setEmail('forum_' . uniqid() . '@example.com');
        $user->setUsername('membre_' . uniqid());
        $user->setRoles(['ROLE_USER']);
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
        return $this->createTopicWithTitle($section, $author, 'Sujet de test');
    }

    private function createTopicWithTitle(ForumSection $section, User $author, string $title): Topic
    {
        $topic = new Topic();
        $topic->setTitle($title);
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

    private function cleanForumData(): void
    {
        $em = static::getContainer()->get('doctrine')->getManager();
        $em->createQuery('DELETE FROM App\Entity\Post')->execute();
        $em->createQuery('DELETE FROM App\Entity\Topic')->execute();
        $em->createQuery('DELETE FROM App\Entity\ForumSection')->execute();
        $em->flush();
    }
}