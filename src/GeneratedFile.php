<?php

namespace MarghineILabs\MarghineGen;

/**
 * Represents a single file produced by a generator.
 */
class GeneratedFile
{
    public function __construct(
        public readonly string $path,
        public readonly string $content,
        public readonly string $type,
        public readonly bool $created = true,
        public readonly ?string $error = null
    ) {}

    public function wasCreated(): bool
    {
        return $this->created && $this->error === null;
    }

    public function toArray(): array
    {
        return [
            'path' => $this->path,
            'type' => $this->type,
            'created' => $this->created,
            'error' => $this->error,
        ];
    }
}
