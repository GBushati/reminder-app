<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Entity\Appointment;
use App\Repository\AppointmentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;

class AppointmentController extends AbstractController
{
    #[Route('/appointments', name: 'app_appointment')]
    public function index(EntityManagerInterface $entityManager, AppointmentRepository $appointmentRepository, Request $request): Response
    {

        $appointments = $appointmentRepository->findBy([], ['date' => 'ASC']);


        $form = $this->createFormBuilder(new Appointment())
        ->add('date', DateType::class, ['widget' => 'single_text'])
        ->add('description', TextType::class)
        ->add('reminderTime', ChoiceType::class, [
            'required' => false,
            'choices' => [
                '- bitte auswählen -' => '',
                '1 Woche' => '1w',
                '2 Wochen' => '2w',
                '2 Tage' => '2d'
            ]
        ])
        ->add('save', SubmitType::class, ['label' => 'SPEICHERN'])
        ->getForm();

        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $appointment = $form->getData();
            $entityManager->persist($appointment);
            $entityManager->flush();
            return $this->redirectToRoute('app_appointment');
        }

        return $this->render('appointment/index.html.twig', [
            'controller_name' => 'AppointmentController',
            'appointments' => $appointments,
            'form' => $form,
        ]);
    }




    #[Route('/appointments/delete/{id}', name:'app_appointment_delete', methods: ['DELETE'])]
    public function delete(EntityManagerInterface $entityManager, int $id, Request $request): Response
    {
        $appointment = $entityManager->getRepository(Appointment::class)->find($id);

        if (!$appointment) {
            if ($request->isXmlHttpRequest()) {
                return new JsonResponse(['error' => 'Appointment not found'], 404);
            }
            throw $this->createNotFoundException('Appointment not found');
        }

        $entityManager->remove($appointment);
        $entityManager->flush();
        if ($request->isXmlHttpRequest()) {
            return new JsonResponse(['success' => true]);
        }

        return $this->redirectToRoute('app_appointment');
    }


    #[Route('/appointments/edit/{id}', name:'app_appointment_edit', methods: ['POST'])]
    public function edit(EntityManagerInterface $entityManager, int $id, Request $request): Response
    {
        $appointment = $entityManager->getRepository(Appointment::class)->find($id);

        if (!$appointment) {
            if ($request->isXmlHttpRequest()) {
                return new JsonResponse(['error' => 'Appointment not found'], 404);
            }
            throw $this->createNotFoundException('Appointment not found');
        }

        $date = new \DateTime($request->get('date'));
        $description = $request->get('description');
        $reminderTime = $request->get('reminderTime');

        $appointment->setDate($date);
        $appointment->setDescription($description);
        $appointment->setReminderTime($reminderTime);

        $entityManager->flush();

        if ($request->isXmlHttpRequest()) {
            return new JsonResponse(['success' => true]);
        }

        return $this->redirectToRoute('app_appointment');
    }

}
