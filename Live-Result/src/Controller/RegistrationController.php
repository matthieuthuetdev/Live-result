<?php

namespace App\Controller;

use App\Entity\User;
use App\Security\LoginFormAuthenticator;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Security\Http\Authentication\UserAuthenticatorInterface;

final class RegistrationController extends AbstractController
{
    #[Route('/inscription', name: 'app_register')]
    public function index(
        Request $request,
        UserRepository $userRepository,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher,
        UserAuthenticatorInterface $userAuthenticator,
        LoginFormAuthenticator $loginFormAuthenticator,
    ): Response
    {
        if (null !== $this->getUser()) {
            return $this->redirectToRoute('app_home_page');
        }

        $data = [
            'email' => trim((string) $request->request->get('email', '')),
            'username' => trim((string) $request->request->get('username', '')),
        ];
        $errors = [];

        if ($request->isMethod('POST')) {
            $plainPassword = (string) $request->request->get('password', '');

            if ('' === $data['email'] && '' === $data['username']) {
                $errors[] = 'Saisissez au moins une adresse mail ou un pseudo.';
            }

            if ('' !== $data['email'] && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'L adresse mail n est pas valide.';
            }

            if ('' !== $data['email'] && $userRepository->findOneBy(['email' => mb_strtolower($data['email'])]) instanceof User) {
                $errors[] = 'Cette adresse mail est deja utilisee.';
            }

            if ('' !== $data['username'] && $userRepository->findOneBy(['username' => $data['username']]) instanceof User) {
                $errors[] = 'Ce pseudo est deja utilise.';
            }

            if (!$this->isPasswordValid($plainPassword)) {
                $errors[] = 'Le mot de passe ne respecte pas toutes les conditions demandees.';
            }

            if ([] === $errors) {
                $user = (new User())
                    ->setEmail('' !== $data['email'] ? $data['email'] : null)
                    ->setUsername('' !== $data['username'] ? $data['username'] : null);
                $user->setPassword($passwordHasher->hashPassword($user, $plainPassword));

                $entityManager->persist($user);
                $entityManager->flush();

                $this->addFlash('success', 'Votre compte a bien ete cree.');

                return $userAuthenticator->authenticateUser($user, $loginFormAuthenticator, $request);
            }
        }

        return $this->render('registration/index.html.twig', [
            'form_data' => $data,
            'errors' => $errors,
        ]);
    }

    private function isPasswordValid(string $plainPassword): bool
    {
        return 1 === preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z\d]).{8,}$/', $plainPassword);
    }
}
