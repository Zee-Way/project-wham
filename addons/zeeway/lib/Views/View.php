<?php

namespace ZeeWay\Views;

class View
{
    protected $template;
    protected $vars = [];
    protected $templatePath;

    public function __construct($template = null)
    {
        $this->templatePath = dirname(dirname(__DIR__)) . '/templates/';
        if ($template) {
            $this->setTemplate($template);
        }
    }

    public function setTemplate($template)
    {
        $this->template = $template;
        return $this;
    }

    public function assign($key, $value)
    {
        $this->vars[$key] = $value;
        return $this;
    }

    public function assignArray(array $vars)
    {
        $this->vars = array_merge($this->vars, $vars);
        return $this;
    }

    public function render()
    {
        if (!$this->template) {
            throw new \RuntimeException('No template specified');
        }

        $templateFile = $this->templatePath . $this->template . '.tpl';
        if (!file_exists($templateFile)) {
            throw new \RuntimeException('Template file not found: ' . $templateFile);
        }

        // Extract variables for use in template
        extract($this->vars);

        // Start output buffering
        ob_start();

        // Include the template
        include $templateFile;

        // Return the rendered content
        return ob_get_clean();
    }

    public function toArray()
    {
        return [
            'templatefile' => $this->template,
            'vars' => $this->vars
        ];
    }

    protected function escape($string)
    {
        return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
    }
}
