<?php

namespace App\Entity;

use App\Repository\FavoriteLeagueRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: FavoriteLeagueRepository::class)]
#[ORM\Table(name: 'favorite_league')]
#[ORM\UniqueConstraint(name: 'uniq_user_league_key', columns: ['user_id', 'league_key'])]
class FavoriteLeague
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'favoriteLeagues')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    #[ORM\Column(length: 40)]
    private string $sport = '';

    #[ORM\Column]
    private int $leagueId = 0;

    #[ORM\Column(name: 'league_key', length: 120)]
    private string $leagueKey = '';

    #[ORM\Column(length: 180)]
    private string $leagueName = '';

    #[ORM\Column(length: 120, nullable: true)]
    private ?string $leagueCountry = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $season = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public static function buildLeagueKey(string $sport, int $leagueId, ?string $season = null): string
    {
        return sprintf('%s:%d', strtolower($sport), $leagueId);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;

        return $this;
    }

    public function getSport(): string
    {
        return $this->sport;
    }

    public function setSport(string $sport): static
    {
        $this->sport = strtolower(trim($sport));

        return $this;
    }

    public function getLeagueId(): int
    {
        return $this->leagueId;
    }

    public function setLeagueId(int $leagueId): static
    {
        $this->leagueId = $leagueId;

        return $this;
    }

    public function getLeagueKey(): string
    {
        return $this->leagueKey;
    }

    public function setLeagueKey(string $leagueKey): static
    {
        $this->leagueKey = $leagueKey;

        return $this;
    }

    public function getLeagueName(): string
    {
        return $this->leagueName;
    }

    public function setLeagueName(string $leagueName): static
    {
        $this->leagueName = trim($leagueName);

        return $this;
    }

    public function getLeagueCountry(): ?string
    {
        return $this->leagueCountry;
    }

    public function setLeagueCountry(?string $leagueCountry): static
    {
        $leagueCountry = null !== $leagueCountry ? trim($leagueCountry) : null;
        $this->leagueCountry = '' !== (string) $leagueCountry ? (string) $leagueCountry : null;

        return $this;
    }

    public function getSeason(): ?string
    {
        return $this->season;
    }

    public function setSeason(?string $season): static
    {
        $season = null !== $season ? trim($season) : null;
        $this->season = '' !== (string) $season ? (string) $season : null;

        return $this;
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
}
