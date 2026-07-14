<?php

namespace App\Security;

use App\Entity\User;
use App\Repository\UserRepository;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;

class AppUserProvider implements UserProviderInterface
{
    public function __construct(
        private readonly UserRepository $userRepository,
    ) {
    }

    public function loadUserByIdentifier(string $identifier): UserInterface
    {
        $user = $this->userRepository->findOneByLogin($identifier);

        if (!$user instanceof User) {
            $exception = new UserNotFoundException(sprintf('Aucun utilisateur trouve pour "%s".', $identifier));
            $exception->setUserIdentifier($identifier);

            throw $exception;
        }

        return $user;
    }

    public function refreshUser(UserInterface $user): UserInterface
    {
        if (!$user instanceof User) {
            throw new UnsupportedUserException(sprintf('Instances of "%s" are not supported.', $user::class));
        }

        $reloadedUser = $this->userRepository->find($user->getId());

        if (!$reloadedUser instanceof User) {
            $exception = new UserNotFoundException('Utilisateur introuvable.');
            $exception->setUserIdentifier($user->getUserIdentifier());

            throw $exception;
        }

        return $reloadedUser;
    }

    public function supportsClass(string $class): bool
    {
        return is_a($class, User::class, true);
    }
}
