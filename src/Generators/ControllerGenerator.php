<?php

namespace MarghineILabs\MarghineGen\Generators;

/**
 * Generates an API Resource Controller.
 *
 * Produces: app/Http/Controllers/Api/{ModelName}Controller.php
 *
 * Delegates all business logic to the Service layer.
 * Uses FormRequest for validation and API Resource for responses.
 */
class ControllerGenerator extends BaseGenerator
{
    protected function outputPath(array $module): string
    {
        return $this->appPath('app', 'Http', 'Controllers', 'Api', $module['name'].'Controller.php');
    }

    protected function buildContent(array $module): string
    {
        $name = $module['name'];
        $namespace = $this->namespace('Http', 'Controllers', 'Api');
        $modelNs = $this->namespace('Models');
        $serviceNs = $this->namespace('Services');
        $requestNs = $this->namespace('Http', 'Requests');
        $resourceNs = $this->namespace('Http', 'Resources');
        $varName = lcfirst($name);
        $apiPrefix = $this->globalSchema['settings']['api']['prefix'] ?? 'api/v1';

        $stub = $this->getStub('controller.api.stub');

        return $this->replacePlaceholders($stub, [
            'NAMESPACE' => $namespace,
            'MODEL_NAMESPACE' => $modelNs,
            'SERVICE_NAMESPACE' => $serviceNs,
            'REQUEST_NAMESPACE' => $requestNs,
            'RESOURCE_NAMESPACE' => $resourceNs,
            'CLASS_NAME' => $name.'Controller',
            'MODEL_NAME' => $name,
            'SERVICE_NAME' => $name.'Service',
            'RESOURCE_NAME' => $name.'Resource',
            'STORE_REQUEST' => 'Store'.$name.'Request',
            'UPDATE_REQUEST' => 'Update'.$name.'Request',
            'VAR_NAME' => $varName,
            'API_PREFIX' => $apiPrefix,
        ]);
    }
}
