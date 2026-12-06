<?php

namespace App\Controller;

use App\Repository\MessageRepository;
use App\Service\MessageReadService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;

#[AsController]
final readonly class MessageBatchMarkReadController
{
    public function __construct(private MessageRepository $messages, private MessageReadService $read)
    {
    }

    public function __invoke(Request $request): Response
    {
        $ids = $request->toArray()['ids'] ?? null;
        if (!is_array($ids) || count($ids) > 250 || array_any($ids, static fn($id) => !is_int($id) || $id <= 0)) {
            return new Response(status: Response::HTTP_BAD_REQUEST);
        }

        foreach ($this->messages->findBy(['id' => $ids]) as $message) {
            $this->read->mark($message);
        }
        $this->read->flush();

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
