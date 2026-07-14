<?php

namespace App\Entity;

use App\Repository\FavoriteMatchRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: FavoriteMatchRepository::class)]
#[ORM\Table(name: 'favorite_match', indexes: [new ORM\Index(name: 'IDX_834BFD56A76ED395', columns: ['user_id'])])]
#[ORM\UniqueConstraint(name: 'uniq_user_match_key', columns: ['user_id', 'match_key'])]
class FavoriteMatch
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'favoriteMatches')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    #[ORM\Column(length: 40)]
    private string $sport = '';

    #[ORM\Column]
    private int $matchId = 0;

    #[ORM\Column(name: 'match_key', length: 120)]
    private string $matchKey = '';

    #[ORM\Column(length: 180)]
    private string $homeTeamName = '';

    #[ORM\Column(length: 180)]
    private string $awayTeamName = '';

    #[ORM\Column(length: 180, nullable: true)]
    private ?string $leagueName = null;

    #[ORM\Column(length: 120, nullable: true)]
    private ?string $leagueCountry = null;

    #[ORM\Column(length: 40, nullable: true)]
    private ?string $matchDate = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public static function buildMatchKey(string $sport, int $matchId): string
    {
        return sprintf('%s:%d', strtolower($sport), $matchId);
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

    public function getMatchId(): int
    {
        return $this->matchId;
    }

    public function setMatchId(int $matchId): static
    {
        $this->matchId = $matchId;

        return $this;
    }

    public function getMatchKey(): string
    {
        return $this->matchKey;
    }

    public function setMatchKey(string $matchKey): static
    {
        $this->matchKey = $matchKey;

        return $this;
    }

    public function getHomeTeamName(): string
    {
        return $this->homeTeamName;
    }

    public function setHomeTeamName(string $homeTeamName): static
    {
        $this->homeTeamName = trim($homeTeamName);

        return $this;
    }

    public function getAwayTeamName(): string
    {
        return $this->awayTeamName;
    }

    public function setAwayTeamName(string $awayTeamName): static
    {
        $this->awayTeamName = trim($awayTeamName);

        return $this;
    }

    public function getLeagueName(): ?string
    {
        return $this->leagueName;
    }

    public function setLeagueName(?string $leagueName): static
    {
        $leagueName = null !== $leagueName ? trim($leagueName) : null;
        $this->leagueName = '' !== (string) $leagueName ? (string) $leagueName : null;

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

    public function getMatchDate(): ?string
    {
        return $this->matchDate;
    }

    public function setMatchDate(?string $matchDate): static
    {
        $matchDate = null !== $matchDate ? trim($matchDate) : null;
        $this->matchDate = '' !== (string) $matchDate ? (string) $matchDate : null;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
