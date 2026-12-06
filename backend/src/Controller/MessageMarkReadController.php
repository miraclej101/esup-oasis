<?php

namespace App\Controller;

use App\Repository\MessageRepository;
use App\Service\MessageReadService;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;

#[AsController]
final readonly class MessageMarkReadController
{
    public function __construct(private MessageRepository $messages, private MessageReadService $read)
    {
    }

    public function __invoke(int $id): Response
    {
        $message = $this->messages->find($id);
        if ($message === null) {
            return new Response(status: Response::HTTP_NOT_FOUND);
        }
        if (!$this->read->mark($message)) {
            return new Response(status: Response::HTTP_FORBIDDEN);
        }
        $this->read->flush();

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
