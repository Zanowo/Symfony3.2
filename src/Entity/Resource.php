<?php

namespace App\Entity;

use App\Repository\ResourceRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ResourceRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Resource
//Resource — сущность, то есть PHP-класс, который Doctrine сохраняет как запись в таблице resource.
//Свойства класса — это поля находки, например название, описание, тип и количество.
{
    // ID новой записи база назначит автоматически.
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    // Название, описание и тип находки.
    #[ORM\Column(length: 120)]
    #[Assert\NotBlank(message: 'Введите название ресурса.')]
    #[Assert\Length(max: 120)]
    private string $name = '';

    #[ORM\Column(type: 'text')]
    #[Assert\NotBlank(message: 'Добавьте описание.')]
    #[Assert\Length(max: 3000)]
    private string $description = '';

    #[ORM\Column(length: 40)]
    #[Assert\NotBlank(message: 'Укажите тип ресурса.')]
    private string $kind = '';

    #[ORM\Column]
    #[Assert\PositiveOrZero(message: 'Количество не может быть отрицательным.')]
    #[Assert\LessThanOrEqual(100000, message: 'Максимальное количество — 100000.')]
    private int $quantity = 0;

    // Храним имя картинки; сам файл находится в public/uploads.
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $imageName = null;

    // У каждой находки выбран один остров.
    //У одной находки один остров. Связь хранится в базе через внешний ключ.
    //Вторая связь, relatedResource, позволяет указать другую связанную находку.
    #[ORM\ManyToOne(targetEntity: Region::class)]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'Выберите остров.')]
    private ?Region $region = null;

    // Связь с другой находкой необязательна.
    #[ORM\ManyToOne(targetEntity: Resource::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Resource $relatedResource = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column]
    private \DateTimeImmutable $updatedAt;

    // При создании объекта записываем текущее время.
    public function __construct() { $this->createdAt = $this->updatedAt = new \DateTimeImmutable(); }
    // Обновляем дату изменения перед сохранением.
    #[ORM\PrePersist, ORM\PreUpdate]
    public function touch(): void { $this->updatedAt = new \DateTimeImmutable(); }
    // Геттеры читают поля, сеттеры задают новые значения.
    public function getId(): ?int { return $this->id; }
    public function getName(): string { return $this->name; }
    public function setName(string $v): static { $this->name = trim($v); return $this; }
    public function getDescription(): string { return $this->description; }
    public function setDescription(string $v): static { $this->description = trim($v); return $this; }
    public function getKind(): string { return $this->kind; }
    public function setKind(string $v): static { $this->kind = trim($v); return $this; }
    public function getQuantity(): int { return $this->quantity; }
    public function setQuantity(int $v): static { $this->quantity = $v; return $this; }
    public function getImageName(): ?string { return $this->imageName; }
    public function setImageName(?string $v): static { $this->imageName = $v; return $this; }
    public function getRegion(): ?Region { return $this->region; }
    public function setRegion(?Region $v): static { $this->region = $v; return $this; }
    public function getRelatedResource(): ?self { return $this->relatedResource; }
    public function setRelatedResource(?self $v): static { $this->relatedResource = $v === $this ? null : $v; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): \DateTimeImmutable { return $this->updatedAt; }
}
