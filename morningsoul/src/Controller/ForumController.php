<?php

namespace App\Controller;

use App\Entity\ForumSection;
use App\Entity\Topic;
use App\Entity\Tag;
use App\Form\TopicFormType;
use App\Repository\AnnouncementRepository;
use App\Repository\ForumSectionRepository;
use App\Repository\PostRepository;
use App\Repository\TopicRepository;
use App\Repository\TagRepository;
use Doctrine\ORM\EntityManagerInterface;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class ForumController extends AbstractController
{
    /**
     * Refactor J : le hub du forum est désormais PUBLIC en lecture
     * (mode « teaser » pour les visiteurs). L'écriture (création de sujet)
     * reste réservée aux membres connectés via une garde manuelle.
     */
    #[Route('/forum', name: 'forum.index', methods: ['GET', 'POST'])]
    public function index(
        AnnouncementRepository $announcementRepository,
        TopicRepository $topicRepository,
        ForumSectionRepository $sectionRepository,
        TagRepository $tagRepository,
        Request $request,
        EntityManagerInterface $em
    ): Response {
        $announcements   = $announcementRepository->findLatest(3);
        $topics          = $topicRepository->findBy([], ['createdAt' => 'DESC'], 6);
        $featuredTopics  = $topicRepository->findBy([], ['createdAt' => 'DESC'], 2);
        $rawSections     = $sectionRepository->findActiveSections();
        $tags            = $tagRepository->findAll();

        $sections = array_values(array_filter($rawSections, fn($s) => $s instanceof ForumSection));

        // Refactor J : la création de sujet exige un compte — les visiteurs
        // reçoivent une réponse conventionnelle les invitant à s'inscrire.
        if ($request->isMethod('POST') && !$this->getUser()) {
            $this->addFlash('info', 'Seules les personnes connectées peuvent créer un sujet. Créez un compte pour participer au forum.');
            return $this->redirectToRoute('auth.register');
        }

        $topic = new Topic();
        $form = $this->createForm(TopicFormType::class, $topic, [
            'available_tags' => $tags
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $topic->setAuthor($this->getUser());
            $topic->updateLastActivity();

            // Vérification d'unicité du titre (insensible à la casse)
            $normalizedTitle = mb_strtolower($topic->getTitle());
            $existing = $topicRepository->createQueryBuilder('t')
                ->where('LOWER(t.title) = :title')
                ->setParameter('title', $normalizedTitle)
                ->getQuery()
                ->getOneOrNullResult();

            if ($existing) {
                $this->addFlash('danger', 'Un topic avec ce titre existe déjà.');
                return $this->redirectToRoute('forum.index');
            }

            // Traitement des tags
            $rawTags = $form->get('tags')->getData();
            $submittedTags = is_array($rawTags)
                ? array_filter(array_map('trim', $rawTags))
                : array_filter(array_map('trim', explode(',', $rawTags)));

            $submittedTags = array_unique($submittedTags);

            if (count($submittedTags) > 10) {
                $this->addFlash('danger', 'Vous ne pouvez pas ajouter plus de 10 tags.');
                return $this->redirectToRoute('forum.index');
            }

            foreach ($submittedTags as $tagName) {
                if (!preg_match('/^[\p{L}0-9\-_\s]{2,30}$/u', $tagName)) continue;

                $existingTag = $tagRepository->findOneBy(['name' => $tagName]);
                if ($existingTag) {
                    $topic->addTag($existingTag);
                } else {
                    $newTag = new Tag();
                    $newTag->setName($tagName);
                    $em->persist($newTag);
                    $topic->addTag($newTag);
                }
            }

            $em->persist($topic);
            $em->flush();

            $this->addFlash('success', 'Topic créé dans la section "' . $topic->getSection()->getTitle() . '"');
            return $this->redirectToRoute('topic.show', ['id' => $topic->getId()]);
        }

        return $this->render('forum/index.html.twig', [
            'announcements'  => $announcements,
            'topics'         => $topics,
            'featuredTopics' => $featuredTopics,
            'sections'       => $sections,
            'tags'           => $tags,
            'form'           => $form->createView(),
        ]);
    }

    #[Route('/forum/section/{slug}', name: 'forum_section')]
    public function showSection(
        string $slug,
        Request $request,
        ForumSectionRepository $repo,
        TopicRepository $topicRepo,
        PostRepository $postRepo,
        PaginatorInterface $paginator
    ): Response {
        $section = $repo->findOneBy(['slug' => $slug]);

        if (!$section) {
            throw $this->createNotFoundException("Section introuvable !");
        }

        // Refactor J : mode visiteur — première page uniquement.
        // Toute tentative de pagination (?page≥2) renvoie vers la page 1
        // avec un message invitant à créer un compte.
        if ($request->query->getInt('page', 1) > 1 && !$this->getUser()) {
            $this->addFlash('info', 'Mode visiteur : seules la première page et les premières réponses sont visibles. Créez un compte pour parcourir toute la section.');
            return $this->redirectToRoute('forum_section', ['slug' => $section->getSlug()]);
        }

        $queryBuilder = $topicRepo->createQueryBuilder('t')
            ->where('t.section = :section')
            ->setParameter('section', $section);

        // Filtre de recherche simple par titre (?q=...).
        $search = trim((string) $request->query->get('q', ''));
        if ($search !== '') {
            $queryBuilder
                ->andWhere('LOWER(t.title) LIKE :q')
                ->setParameter('q', '%'.mb_strtolower($search).'%');
        }

        $query = $queryBuilder->orderBy('t.createdAt', 'DESC')->getQuery();

        $pagination = $paginator->paginate(
            $query,
            $request->query->getInt('page', 1),
            6
        );

        // Précharge le compteur de réponses de tous les topics d'un coup (N+1 évité).
        $topics = $pagination->getItems();
        $counts = $postRepo->countPostsByTopics(is_array($topics) ? $topics : iterator_to_array($topics));
        foreach ($topics as $topic) {
            $topic->setPostCount($counts[$topic->getId()] ?? 0);
        }

        return $this->render('forum/section_detail.html.twig', [
            'section'    => $section,
            'topics'     => $pagination,
            'topicCount' => $pagination->getTotalItemCount(),
            'q'          => $search,
        ]);
    }

    #[Route('/forum/rules', name: 'forum.rules')]
    public function rules(): Response
    {
        return $this->render('forum/rules.html.twig');
    }
}