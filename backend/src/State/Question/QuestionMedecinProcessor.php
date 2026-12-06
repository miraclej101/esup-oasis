<?php

namespace App\State\Question;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\ApiResource\Question;
use App\ApiResource\QuestionMedecinConfiguration;
use App\Repository\QuestionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/** @implements ProcessorInterface<QuestionMedecinConfiguration, Question> */
final readonly class QuestionMedecinProcessor implements ProcessorInterface
{
    public function __construct(private QuestionRepository $questions, private EntityManagerInterface $em)
    {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Question
    {
        $question = $this->questions->find($uriVariables['id']) ?? throw new NotFoundHttpException();
        if ($data->receptionAutomatiqueApresDepotMedecin === true
            && $question->getTypeReponse() !== \App\Entity\Question::TYPE_FILE) {
            throw new UnprocessableEntityHttpException('La réception automatique nécessite une question de type fichier.');
        }
        if ($data->modifiableParMedecin !== null) {
            $question->setModifiableParMedecin($data->modifiableParMedecin);
        }
        if ($data->receptionAutomatiqueApresDepotMedecin !== null) {
            $question->setReceptionAutomatiqueApresDepotMedecin($data->receptionAutomatiqueApresDepotMedecin);
        }
        $this->em->flush();

        return new Question($question);
    }
}
