<?php

namespace MarghineILabs\MarghineGen;

/**
 * Holds all files generated in one MarghineGen run.
 * Provides a structured, presentable summary.
 */
class GenerationResult
{
    protected string $projectName;

    protected array $modules = [];

    protected array $globals = [];

    protected array $errors = [];

    public function __construct(string $projectName)
    {
        $this->projectName = $projectName;
    }

    public function addModuleResults(string $moduleName, array $files): void
    {
        $this->modules[$moduleName] = $files;
    }

    public function addGlobal(string $key, GeneratedFile $file): void
    {
        $this->globals[$key] = $file;
    }

    public function addError(string $error): void
    {
        $this->errors[] = $error;
    }

    public function getModules(): array
    {
        return $this->modules;
    }

    public function getGlobals(): array
    {
        return $this->globals;
    }

    public function getErrors(): array
    {
        return $this->errors;
    }

    public function hasErrors(): bool
    {
        return ! empty($this->errors);
    }

    public function totalFilesGenerated(): int
    {
        $count = count($this->globals);
        foreach ($this->modules as $files) {
            $count += count($files);
        }

        return $count;
    }

    public function toArray(): array
    {
        return [
            'project' => $this->projectName,
            'modules' => array_map(
                fn ($files) => array_map(fn (GeneratedFile $f) => $f->toArray(), $files),
                $this->modules
            ),
            'globals' => array_map(fn (GeneratedFile $f) => $f->toArray(), $this->globals),
            'total' => $this->totalFilesGenerated(),
            'errors' => $this->errors,
        ];
    }
}
