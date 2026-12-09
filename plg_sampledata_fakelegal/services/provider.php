<?php
/**
 * @package     Joomla.Plugin
 * @subpackage  Sampledata.fakelegal
 * @copyright   (C) 2026 Brian Teeman
 * @license     GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\Database\DatabaseInterface;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use Teeman\Plugin\SampleData\FakeLegal\Extension\FakeLegal;

return new class () implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->set(PluginInterface::class, $container->lazy(FakeLegal::class, function (Container $container) {
            $plugin = new FakeLegal((array) PluginHelper::getPlugin('sampledata', 'fakelegal'));
            $plugin->setApplication(Factory::getApplication());
            $plugin->setDatabase($container->get(DatabaseInterface::class));
            return $plugin;
        }));
    }
};
