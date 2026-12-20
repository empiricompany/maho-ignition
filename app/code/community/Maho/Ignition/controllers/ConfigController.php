<?php

declare(strict_types=1);

class Maho_Ignition_ConfigController extends Mage_Core_Controller_Front_Action
{
    #[\Override]
    public function preDispatch(): static
    {
        // 26.11 declares _publicActions untyped and 27.x typed; neither declaration
        // can be repeated in a child that supports both, and 26.9 has no property.
        $reflection = new ReflectionObject($this);
        if ($reflection->hasProperty('_publicActions')) {
            $reflection->getProperty('_publicActions')->setValue($this, ['update']);
        }

        return parent::preDispatch();
    }

    #[Maho\Config\Route('/_ignition/update-config', methods: ['POST'])]
    public function updateAction(): void
    {
        $response = $this->getResponse();
        if (!$response instanceof Mage_Core_Controller_Response_Http) {
            return;
        }

        $request = $this->getRequest();
        if (!$request instanceof Mage_Core_Controller_Request_Http) {
            return;
        }

        $response->setHeader('Content-type', 'application/json');

        /** @var Maho_Ignition_Helper_Data $helper */
        $helper = Mage::helper('maho_ignition');
        if (!$helper->shouldPrintIgnition()) {
            $response->setHttpResponseCode(404);
            $response->setBody('false');
            return;
        }

        $rawBody = $request->getRawBody();
        if ($rawBody === false) {
            $response->setHttpResponseCode(400);
            $response->setBody('false');
            return;
        }

        try {
            $decoded = Mage::helper('core')->jsonDecode($rawBody);
        } catch (JsonException) {
            $response->setHttpResponseCode(400);
            $response->setBody('false');
            return;
        }

        if (!is_array($decoded)) {
            $response->setHttpResponseCode(400);
            $response->setBody('false');
            return;
        }

        /** @var array<string> $params */
        $params = $decoded;
        $result = $this->updateConfig($params);
        if (!$result) {
            $response->setHttpResponseCode(400);
        }

        $response->setBody(Mage::helper('core')->jsonEncode($result));
    }

    /**
     * @param array<string> $config
     */
    private function updateConfig(array $config): bool
    {
        /** @var Maho_Ignition_Helper_Data $_helper */
        $_helper = Mage::helper('maho_ignition');
        if (isset($config['theme'])) {
            $_helper->setTheme($config['theme']);
        }
        if (isset($config['editor'])) {
            $_helper->setEditor($config['editor']);
        }
        return true;
    }
}
