<?php

namespace App\Services\AiTools;

use App\Contracts\AiTool;
use InvalidArgumentException;

class AiToolRegistry
{
    /** @var array<string, AiTool> */
    private array $tools = [];

    /**
     * @param  array<int, AiTool>  $tools
     */
    public function __construct(array $tools)
    {
        foreach ($tools as $tool) {
            $this->tools[$tool->name()] = $tool;
        }
    }

    public function execute(string $name, mixed $arguments): array
    {
        if (! isset($this->tools[$name])) {
            throw new InvalidArgumentException("Unknown tool: {$name}");
        }

        if (! is_array($arguments)) {
            throw new InvalidArgumentException('Tool arguments must be an object.');
        }

        $this->validate($name, $arguments);

        return $this->tools[$name]->execute($arguments);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function definitions(): array
    {
        return array_map(fn (AiTool $tool): array => [
            'type' => 'function',
            'function' => [
                'name' => $tool->name(),
                'description' => $tool->description(),
                'parameters' => $tool->parameters(),
            ],
        ], array_values($this->tools));
    }

    /**
     * @param  array<string, mixed>  $arguments
     */
    private function validate(string $name, array $arguments): void
    {
        $parameters = $this->tools[$name]->parameters();
        $required = $parameters['required'] ?? [];

        foreach ($required as $field) {
            if (! array_key_exists($field, $arguments)) {
                throw new InvalidArgumentException("Missing required argument: {$field}");
            }
        }

        foreach ($parameters['properties'] ?? [] as $field => $schema) {
            if (! array_key_exists($field, $arguments)) {
                continue;
            }

            $value = $arguments[$field];

            if (($schema['type'] ?? null) === 'string' && ! is_string($value)) {
                throw new InvalidArgumentException("Argument {$field} must be a string.");
            }

            if (($schema['type'] ?? null) === 'array' && ! is_array($value)) {
                throw new InvalidArgumentException("Argument {$field} must be an array.");
            }

            if (isset($schema['minLength']) && is_string($value) && mb_strlen($value) < $schema['minLength']) {
                throw new InvalidArgumentException("Argument {$field} is too short.");
            }

            if (isset($schema['maxLength']) && is_string($value) && mb_strlen($value) > $schema['maxLength']) {
                throw new InvalidArgumentException("Argument {$field} is too long.");
            }

            if (isset($schema['maxItems']) && is_array($value) && count($value) > $schema['maxItems']) {
                throw new InvalidArgumentException("Argument {$field} has too many items.");
            }

            if (($schema['type'] ?? null) === 'array') {
                $itemType = $schema['items']['type'] ?? null;

                foreach ($value as $item) {
                    if ($itemType === 'string' && ! is_string($item)) {
                        throw new InvalidArgumentException("Items in {$field} must be strings.");
                    }
                }
            }
        }

        $allowed = array_keys($parameters['properties'] ?? []);
        foreach (array_keys($arguments) as $field) {
            if (! in_array($field, $allowed, true)) {
                throw new InvalidArgumentException("Unexpected argument: {$field}");
            }
        }
    }
}
