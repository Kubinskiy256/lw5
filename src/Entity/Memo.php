<?php

namespace App\Entity;

use App\Repository\MemoRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: MemoRepository::class)]
#[ORM\Table(name: 'memos')]
class Memo
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['memo:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(groups: ['create', 'update'], message: 'Заголовок обязателен')]
    #[Assert\Length(min: 3, max: 255, groups: ['create', 'update'])]
    #[Groups(['memo:read'])]
    private ?string $headline = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank(groups: ['create', 'update'], message: 'Текст заметки не может быть пустым')]
    #[Groups(['memo:read'])]
    private ?string $body = null;

    #[ORM\Column]
    #[Groups(['memo:read'])]
    private ?\DateTimeImmutable $createdOn = null;

    public function __construct()
    {
        $this->createdOn = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getHeadline(): ?string
    {
        return $this->headline;
    }

    public function setHeadline(string $headline): static
    {
        $this->headline = $headline;
        return $this;
    }

    public function getBody(): ?string
    {
        return $this->body;
    }

    public function setBody(string $body): static
    {
        $this->body = $body;
        return $this;
    }

    public function getCreatedOn(): ?\DateTimeImmutable
    {
        return $this->createdOn;
    }
}