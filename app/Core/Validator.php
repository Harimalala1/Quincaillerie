<?php

declare(strict_types=1);

namespace App\Core;

final class Validator
{
    /** @var array<string, string> */
    private array $errors = [];

    private function __construct(private readonly array $labels)
    {
    }

    /**
     * @param array<string, mixed>  $data
     * @param array<string, string> $rules  ex. ['nom' => 'required|max:255']
     * @param array<string, string> $labels
     */
    public static function make(array $data, array $rules, array $labels = []): self
    {
        $validator = new self($labels);

        foreach ($rules as $champ => $jeuDeRegles) {
            $valeur = $data[$champ] ?? null;
            $liste = explode('|', $jeuDeRegles);
            $nullable = in_array('nullable', $liste, true);
            $vide = $valeur === null || (is_string($valeur) && trim($valeur) === '');

            if ($vide && $nullable) {
                continue;
            }

            foreach ($liste as $regle) {
                if ($regle === 'nullable') {
                    continue;
                }

                [$nom, $parametre] = array_pad(explode(':', $regle, 2), 2, null);

                if (!$validator->verifier($nom, $parametre, $champ, $valeur, $data)) {
                    break; // une seule erreur par champ
                }
            }
        }

        return $validator;
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    /** @return array<string, string> */
    public function errors(): array
    {
        return $this->errors;
    }

    private function verifier(
        string $regle,
        ?string $parametre,
        string $champ,
        mixed $valeur,
        array $data
    ): bool {
        $label = $this->labels[$champ] ?? ucfirst(str_replace('_', ' ', $champ));

        switch ($regle) {
            case 'required':
                if ($valeur === null || (is_string($valeur) && trim($valeur) === '')) {
                    return $this->fail($champ, "Le champ « {$label} » est obligatoire.");
                }
                return true;

            case 'email':
                if (!filter_var((string) $valeur, FILTER_VALIDATE_EMAIL)) {
                    return $this->fail($champ, "Le champ « {$label} » doit être une adresse e-mail valide.");
                }
                return true;

            case 'integer':
                if ($valeur === null || $valeur === '' || filter_var($valeur, FILTER_VALIDATE_INT) === false) {
                    return $this->fail($champ, "Le champ « {$label} » doit être un nombre entier.");
                }
                return true;

            case 'numeric':
                if (!is_numeric($valeur)) {
                    return $this->fail($champ, "Le champ « {$label} » doit être un nombre.");
                }
                return true;

            case 'min_value':
                if (!is_numeric($valeur) || (float) $valeur < (float) $parametre) {
                    return $this->fail($champ, "Le champ « {$label} » ne peut pas être inférieur à {$parametre}.");
                }
                return true;

            case 'max_value':
                if (!is_numeric($valeur) || (float) $valeur > (float) $parametre) {
                    return $this->fail($champ, "Le champ « {$label} » ne peut pas dépasser {$parametre}.");
                }
                return true;

            case 'min':
                if (mb_strlen((string) $valeur) < (int) $parametre) {
                    return $this->fail($champ, "Le champ « {$label} » doit contenir au moins {$parametre} caractères.");
                }
                return true;

            case 'max':
                if (mb_strlen((string) $valeur) > (int) $parametre) {
                    return $this->fail($champ, "Le champ « {$label} » ne doit pas dépasser {$parametre} caractères.");
                }
                return true;

            case 'in':
                $valeurs = explode(',', (string) $parametre);
                if (!in_array((string) $valeur, $valeurs, true)) {
                    return $this->fail($champ, "La valeur du champ « {$label} » est invalide.");
                }
                return true;

            case 'date':
                if (!is_string($valeur)
                    || preg_match('/^\d{4}-\d{2}-\d{2}$/', $valeur) !== 1
                    || !checkdate((int) substr($valeur, 5, 2), (int) substr($valeur, 8, 2), (int) substr($valeur, 0, 4))
                ) {
                    return $this->fail($champ, "Le champ « {$label} » doit être une date valide (AAAA-MM-JJ).");
                }
                return true;

            case 'same':
                if ((string) $valeur !== (string) ($data[(string) $parametre] ?? '')) {
                    $autre = $this->labels[(string) $parametre]
                        ?? ucfirst(str_replace('_', ' ', (string) $parametre));

                    return $this->fail($champ, "Les champs « {$label} » et « {$autre} » doivent correspondre.");
                }
                return true;

            default:
                return true;
        }
    }

    private function fail(string $champ, string $message): bool
    {
        $this->errors[$champ] ??= $message;

        return false;
    }
}
