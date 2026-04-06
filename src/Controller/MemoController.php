<?php

namespace App\Controller;

use App\Entity\Memo;
use App\Repository\MemoRepository;
use Doctrine\ORM\EntityManagerInterface;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/memos')]
#[OA\Tag(name: 'Memos', description: 'Операции с заметками')]
class MemoController extends AbstractController
{
    public function __construct(
        private MemoRepository $memoRepo,
        private EntityManagerInterface $em,
        private ValidatorInterface $validator,
        private SerializerInterface $serializer
    ) {}

    #[Route('', name: 'api_memos_index', methods: ['GET'])]
    #[OA\Get(
        summary: 'Получить все заметки',
        tags: ['Memos'],
        parameters: [
            new OA\QueryParameter(name: 'keyword', description: 'Поисковый запрос', schema: new OA\Schema(type: 'string')),
            new OA\QueryParameter(name: 'sortBy', description: 'Поле сортировки', schema: new OA\Schema(type: 'string', enum: ['createdOn', 'headline', 'id'])),
            new OA\QueryParameter(name: 'direction', description: 'Направление', schema: new OA\Schema(type: 'string', enum: ['asc', 'desc'])),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Список заметок',
                content: new OA\JsonContent(
                    type: 'array',
                    items: new OA\Items(
                        type: 'object',
                        properties: [
                            new OA\Property(property: 'id', type: 'integer', example: 5),
                            new OA\Property(property: 'headline', type: 'string', example: 'План на неделю'),
                            new OA\Property(property: 'body', type: 'string', example: 'Список задач...'),
                            new OA\Property(property: 'createdOn', type: 'string', format: 'date-time', example: '2024-01-15T10:30:00+00:00'),
                        ]
                    )
                )
            )
        ]
    )]
    public function index(Request $request): JsonResponse
    {
        $keyword = $request->query->get('keyword');
        $sortBy = $request->query->get('sortBy', 'createdOn');
        $direction = $request->query->get('direction', 'desc');

        $items = $this->memoRepo->findAllWithFilters($keyword, $sortBy, $direction);

        return $this->json($items, Response::HTTP_OK, [], ['groups' => 'memo:read']);
    }

    #[Route('/{identifier}', name: 'api_memos_get', methods: ['GET'])]
    #[OA\Get(
        summary: 'Получить заметку по ID',
        tags: ['Memos'],
        parameters: [
            new OA\Parameter(name: 'identifier', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Заметка найдена',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'id', type: 'integer', example: 5),
                        new OA\Property(property: 'headline', type: 'string', example: 'План на неделю'),
                        new OA\Property(property: 'body', type: 'string', example: 'Список задач...'),
                        new OA\Property(property: 'createdOn', type: 'string', format: 'date-time', example: '2024-01-15T10:30:00+00:00'),
                    ]
                )
            ),
            new OA\Response(
                response: 404,
                description: 'Запись не найдена',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Memo not found')
                    ]
                )
            )
        ]
    )]
    public function get(int $identifier): JsonResponse
    {
        $item = $this->memoRepo->find($identifier);

        if (!$item) {
            throw new NotFoundHttpException('Memo not found');
        }

        return $this->json($item, Response::HTTP_OK, [], ['groups' => 'memo:read']);
    }

    #[Route('', name: 'api_memos_new', methods: ['POST'])]
    #[OA\Post(
        summary: 'Создать новую заметку',
        tags: ['Memos'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                type: 'object',
                required: ['headline', 'body'],
                properties: [
                    new OA\Property(property: 'headline', type: 'string', example: 'Срочная задача'),
                    new OA\Property(property: 'body', type: 'string', example: 'Описание задачи...'),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'Заметка успешно создана',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'id', type: 'integer', example: 5),
                        new OA\Property(property: 'headline', type: 'string', example: 'Срочная задача'),
                        new OA\Property(property: 'body', type: 'string', example: 'Описание задачи...'),
                        new OA\Property(property: 'createdOn', type: 'string', format: 'date-time', example: '2024-01-15T10:30:00+00:00'),
                    ]
                )
            ),
            new OA\Response(
                response: 400,
                description: 'Ошибка валидации',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'validation_errors', type: 'string', example: 'headline: Заголовок обязателен')
                    ]
                )
            )
        ]
    )]
    public function new(Request $request): JsonResponse
    {
        $memo = $this->serializer->deserialize($request->getContent(), Memo::class, 'json');

        $violations = $this->validator->validate($memo, null, ['create']);
        if ($violations->count() > 0) {
            return $this->json(['validation_errors' => (string) $violations], Response::HTTP_BAD_REQUEST);
        }

        $this->em->persist($memo);
        $this->em->flush();

        return $this->json($memo, Response::HTTP_CREATED, [], ['groups' => 'memo:read']);
    }

    #[Route('/{identifier}', name: 'api_memos_edit', methods: ['PUT'])]
    #[OA\Put(
        summary: 'Редактировать заметку',
        tags: ['Memos'],
        parameters: [
            new OA\Parameter(name: 'identifier', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                type: 'object',
                properties: [
                    new OA\Property(property: 'headline', type: 'string', example: 'Изменённый заголовок'),
                    new OA\Property(property: 'body', type: 'string', example: 'Изменённый текст'),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Заметка обновлена',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'id', type: 'integer', example: 5),
                        new OA\Property(property: 'headline', type: 'string', example: 'Изменённый заголовок'),
                        new OA\Property(property: 'body', type: 'string', example: 'Изменённый текст'),
                        new OA\Property(property: 'createdOn', type: 'string', format: 'date-time', example: '2024-01-15T10:30:00+00:00'),
                    ]
                )
            ),
            new OA\Response(
                response: 404,
                description: 'Запись не найдена',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Memo not found')
                    ]
                )
            ),
            new OA\Response(
                response: 400,
                description: 'Ошибка валидации',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'validation_errors', type: 'string', example: 'headline: Заголовок обязателен')
                    ]
                )
            )
        ]
    )]
    public function edit(Request $request, int $identifier): JsonResponse
    {
        $memo = $this->memoRepo->find($identifier);
        if (!$memo) {
            throw new NotFoundHttpException('Memo not found');
        }

        $this->serializer->deserialize($request->getContent(), Memo::class, 'json', [
            'object_to_populate' => $memo,
            'ignore_extra_attributes' => true,
        ]);

        $violations = $this->validator->validate($memo, null, ['update']);
        if ($violations->count() > 0) {
            return $this->json(['validation_errors' => (string) $violations], Response::HTTP_BAD_REQUEST);
        }

        $this->em->flush();

        return $this->json($memo, Response::HTTP_OK, [], ['groups' => 'memo:read']);
    }

    #[Route('/{identifier}', name: 'api_memos_remove', methods: ['DELETE'])]
    #[OA\Delete(
        summary: 'Удалить заметку',
        tags: ['Memos'],
        parameters: [
            new OA\Parameter(name: 'identifier', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))
        ],
        responses: [
            new OA\Response(
                response: 204,
                description: 'Заметка удалена'
            ),
            new OA\Response(
                response: 404,
                description: 'Запись не найдена',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Memo not found')
                    ]
                )
            )
        ]
    )]
    public function remove(int $identifier): JsonResponse
    {
        $memo = $this->memoRepo->find($identifier);
        if (!$memo) {
            throw new NotFoundHttpException('Memo not found');
        }

        $this->em->remove($memo);
        $this->em->flush();

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }
}