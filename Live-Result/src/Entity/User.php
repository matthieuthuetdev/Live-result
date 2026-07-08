<?php

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: 'app_user')]
#[ORM\UniqueConstraint(name: 'uniq_user_email', columns: ['email'])]
#[ORM\UniqueConstraint(name: 'uniq_user_username', columns: ['username'])]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180, unique: true, nullable: true)]
    private ?string $email = null;

    #[ORM\Column(length: 80, unique: true, nullable: true)]
    private ?string $username = null;

    /**
     * @var list<string>
     */
    #[ORM\Column]
    private array $roles = [];

    #[ORM\Column]
    private string $password = '';

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    /**
     * @var Collection<int, FavoriteLeague>
     */
    #[ORM\OneToMany(mappedBy: 'user', targetEntity: FavoriteLeague::class, orphanRemoval: true)]
    private Collection $favoriteLeagues;

    /**
     * @var Collection<int, FavoriteMatch>
     */
    #[ORM\OneToMany(mappedBy: 'user', targetEntity: FavoriteMatch::class, orphanRemoval: true)]
    private Collection $favoriteMatches;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->favoriteLeagues = new ArrayCollection();
        $this->favoriteMatches = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(?string $email): static
    {
        $email = null !== $email ? trim($email) : null;
        $this->email = '' !== (string) $email ? mb_strtolower((string) $email) : null;

        return $this;
    }

    public function getUsername(): ?string
    {
        return $this->username;
    }

    public function setUsername(?string $username): static
    {
        $username = null !== $username ? trim($username) : null;
        $this->username = '' !== (string) $username ? (string) $username : null;

        return $this;
    }

    public function getUserIdentifier(): string
    {
        return $this->email ?? $this->username ?? sprintf('user-%s', $this->id ?? 'new');
    }

    /**
     * @return list<string>
     */
    public function getRoles(): array
    {
        $roles = $this->roles;
        $roles[] = 'ROLE_USER';

        return array_values(array_unique($roles));
    }

    /**
     * @param list<string> $roles
     */
    public function setRoles(array $roles): static
    {
        $this->roles = $roles;

        return $this;
    }

    public function getPassword(): string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;

        return $this;
    }

    public function eraseCredentials(): void
    {
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    /**
     * @return Collection<int, FavoriteLeague>
     */
    public function getFavoriteLeagues(): Collection
    {
        return $this->favoriteLeagues;
    }

    public function addFavoriteLeague(FavoriteLeague $favoriteLeague): static
    {
        if (!$this->favoriteLeagues->contains($favoriteLeague)) {
            $this->favoriteLeagues->add($favoriteLeague);
            $favoriteLeague->setUser($this);
        }

        return $this;
    }

    public function removeFavoriteLeague(FavoriteLeague $favoriteLeague): static
    {
        if ($this->favoriteLeagues->removeElement($favoriteLeague) && $favoriteLeague->getUser() === $this) {
            $favoriteLeague->setUser(null);
        }

        return $this;
    }

    /**
     * @return Collection<int, FavoriteMatch>
     */
    public function getFavoriteMatches(): Collection
    {
        return $this->favoriteMatches;
    }

    public function addFavoriteMatch(FavoriteMatch $favoriteMatch): static
    {
        if (!$this->favoriteMatches->contains($favoriteMatch)) {
            $this->favoriteMatches->add($favoriteMatch);
            $favoriteMatch->setUser($this);
        }

        return $this;
    }

    public function removeFavoriteMatch(FavoriteMatch $favoriteMatch): static
    {
        if ($this->favoriteMatches->removeElement($favoriteMatch) && $favoriteMatch->getUser() === $this) {
            $favoriteMatch->setUser(null);
        }

        return $this;
    }
}
