<?php
/**
 * @package     Joomla.Plugin
 * @subpackage  Sampledata.fakelegal
 * @copyright   (C) 2026 Brian Teeman
 * @license     GNU General Public License version 2 or later
 */
namespace Teeman\Plugin\SampleData\FakeLegal\Extension;

\defined('_JEXEC') or die;

use Joomla\CMS\Event\Plugin\AjaxEvent;
use Joomla\CMS\Event\SampleData\GetOverviewEvent;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Multilanguage;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Workflow\Workflow;
use Joomla\Database\DatabaseAwareTrait;
use Joomla\Event\SubscriberInterface;

/**
 * Sample Data plugin for creating fictional legal content.
 */
final class FakeLegal extends CMSPlugin implements SubscriberInterface
{
    use DatabaseAwareTrait;

    protected $autoloadLanguage = true;

    private const MARKER = 'plg_sampledata_fakelegal';

    private const DOCUMENTS = [
        'copyright' => 'copyright-notice',
        'terms' => 'terms-and-conditions',
        'privacy' => 'privacy-policy',
        'cookies' => 'cookie-policy',
        'impressum' => 'impressum',
        'disclaimer' => 'website-disclaimer',
        'accessibility' => 'accessibility-statement',
        'returns' => 'returns-and-refunds',
        'shipping' => 'shipping-policy',
        'community' => 'community-guidelines',
    ];

    public static function getSubscribedEvents(): array
    {
        return ['onSampledataGetOverview' => 'onSampledataGetOverview', 'onAjaxSampledataApplyStep1' => 'onAjaxSampledataApplyStep1'];
    }

    public function onSampledataGetOverview(GetOverviewEvent $event): void
    {
        if (!$this->getApplication()->getIdentity()->authorise('core.create', 'com_content')) {
            return;
        }
        $data = new \stdClass();
        $data->name = $this->_name;
        $data->title = Text::_('PLG_SAMPLEDATA_FAKELEGAL_OVERVIEW_TITLE');
        $data->description = Text::_('PLG_SAMPLEDATA_FAKELEGAL_OVERVIEW_DESC');
        $data->icon = 'file-alt';
        $data->steps = 1;
        $event->addResult($data);
    }

    public function onAjaxSampledataApplyStep1(AjaxEvent $event): void
    {
        if ($this->getApplication()->getInput()->get('type') !== $this->_name) {
            return;
        }
        if (!Session::checkToken('get')) {
            $event->addResult(['success' => false, 'message' => Text::_('JINVALID_TOKEN')]);
            return;
        }
        if (!$this->getApplication()->getIdentity()->authorise('core.create', 'com_content')) {
            $event->addResult(['success' => false, 'message' => Text::_('JERROR_ALERTNOAUTHOR')]);
            return;
        }
        try {
            $selected = $this->params->get('documents', []);
            if (!is_array($selected)) {
                $selected = array_filter(explode(',', (string) $selected));
            }
            $selected = array_unique($selected);

            if (in_array('all', $selected, true)) {
                $selected = array_keys(self::DOCUMENTS);
            } else {
                $selected = array_values(array_intersect($selected, array_keys(self::DOCUMENTS)));
            }
            if (!$selected) {
                throw new \RuntimeException(Text::_('PLG_SAMPLEDATA_FAKELEGAL_ERROR_NO_DOCUMENTS'));
            }
            $created = $this->generate($selected);
            $event->addResult(['success' => true, 'message' => Text::sprintf('PLG_SAMPLEDATA_FAKELEGAL_RESULT', $created)]);
        } catch (\Throwable $e) {
            $event->addResult(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    private function generate(array $selected): int
    {
        $db = $this->getDatabase();
        $categoryId = $this->ensureCategory($db);
        $this->ensureMenu($db);
        $language = Multilanguage::isEnabled($this->getApplication(), $db)
            ? $this->getApplication()->getLanguage()->getTag()
            : '*';
        $created = 0;
        foreach ($selected as $key) {
            $languageKey = 'PLG_SAMPLEDATA_FAKELEGAL_DOC_' . strtoupper($key);
            $document = [
                'title' => Text::_($languageKey . '_TITLE'),
                'alias' => self::DOCUMENTS[$key],
                'intro' => Text::_($languageKey . '_INTRO'),
                'body' => Text::_($languageKey . '_BODY'),
            ];
            $articleId = $this->ensureArticle($db, $key, $document, $categoryId, $language);
            $this->ensureMenuItem($db, $key, $document, $articleId, $language);
            $created++;
        }
        $this->removeUnselected($db, $selected);
        $this->ensureMenuModule($db, $language);
        return $created;
    }

    private function ensureCategory($db): int
    {
        $id = $this->findId($db, '#__categories', self::MARKER);
        $table = new \Joomla\Component\Categories\Administrator\Table\CategoryTable($db);
        if ($id) {
            $table->load($id);
        } else {
            $table->setLocation(1, 'last-child');
        }
        $table->bind(['title' => Text::_('PLG_SAMPLEDATA_FAKELEGAL_CATEGORY_TITLE'), 'alias' => 'legal-documents', 'extension' => 'com_content', 'description' => Text::_('PLG_SAMPLEDATA_FAKELEGAL_CATEGORY_DESC'), 'published' => 1, 'access' => 1, 'language' => '*', 'note' => self::MARKER, 'params' => '{}', 'metadata' => '{}']);
        if (!$table->check() || !$table->store()) {
            throw new \RuntimeException(Text::_('PLG_SAMPLEDATA_FAKELEGAL_ERROR_CATEGORY') . ' ' . $table->getError());
        }
        return (int) $table->id;
    }

    private function ensureArticle($db, string $key, array $document, int $categoryId, string $language): int
    {
        $note = Text::_('PLG_SAMPLEDATA_FAKELEGAL_DOCUMENT_NOTE');
        $query = $db->getQuery(true)
            ->select('id')
            ->from('#__content')
            ->where('catid = ' . $categoryId)
            ->where('alias = ' . $db->quote($document['alias']))
            ->where('note = ' . $db->quote($note));
        $db->setQuery($query);
        $id = (int) $db->loadResult();
        $article = $this->getApplication()
            ->bootComponent('com_content')
            ->getMVCFactory()
            ->createTable('Article', 'Administrator', ['dbo' => $db]);

        if ($id) {
            $article->load($id);
        }

        $warning = '<div class="alert alert-info w-100">' . Text::_('PLG_SAMPLEDATA_FAKELEGAL_DOCUMENT_WARNING') . '</div>';
        $now = Factory::getDate()->toSql();

        if (!$article->bind([
            'title' => $document['title'],
            'alias' => $document['alias'],
            'introtext' => '<p>' . $document['intro'] . '</p>',
            'fulltext' => $document['body'] . $warning,
            'state' => 1,
            'catid' => $categoryId,
            'created' => $now,
            'created_by' => (int) $this->getApplication()->getIdentity()->id,
            'publish_up' => $now,
            'modified' => $now,
            'modified_by' => (int) $this->getApplication()->getIdentity()->id,
            'access' => 1,
            'language' => $language,
            'note' => $note,
            'attribs' => '{}',
            'metadata' => '{}',
            'urls' => '{}',
            'images' => '{}',
            'version' => 1,
            'ordering' => 0,
        ])) {
            throw new \RuntimeException('Could not bind ' . $document['title'] . ': ' . $article->getError());
        }

        if (!$article->check() || !$article->store(true)) {
            throw new \RuntimeException('Could not save ' . $document['title'] . ': ' . $article->getError());
        }

        $articleId = (int) $article->get('id');
        $workflow = new Workflow('com_content.article', $this->getApplication(), $db);
        $stageId = (int) $workflow->getDefaultStageByCategory($categoryId);

        if (!$stageId) {
            throw new \RuntimeException('Could not determine the default workflow stage for ' . $document['title'] . '.');
        }

        $associationQuery = $db->getQuery(true)
            ->select('item_id')
            ->from('#__workflow_associations')
            ->where('item_id = ' . $articleId)
            ->where('extension = ' . $db->quote('com_content.article'));
        $db->setQuery($associationQuery);
        $hasAssociation = (bool) $db->loadResult();

        $associationSaved = $hasAssociation
            ? $workflow->updateAssociations([$articleId], $stageId)
            : $workflow->createAssociation($articleId, $stageId);

        if (!$associationSaved) {
            throw new \RuntimeException('Could not create the workflow association for ' . $document['title'] . '.');
        }

        return $articleId;
    }

    private function ensureMenu($db): void
    {
        $query = $db->getQuery(true)->select('id')->from('#__menu_types')->where('menutype = ' . $db->quote('legal'));
        $db->setQuery($query);
        if ((int) $db->loadResult()) {
            return;
        }
        $query = $db->getQuery(true)->insert('#__menu_types')->columns(['menutype', 'title', 'description'])->values($db->quote('legal') . ', ' . $db->quote(Text::_('PLG_SAMPLEDATA_FAKELEGAL_MENU_TITLE')) . ', ' . $db->quote(Text::_('PLG_SAMPLEDATA_FAKELEGAL_MENU_DESC')));
        $db->setQuery($query)->execute();
    }

    private function ensureMenuItem($db, string $key, array $document, int $articleId, string $language): void
    {
        $note = Text::_('PLG_SAMPLEDATA_FAKELEGAL_DOCUMENT_NOTE');
        $query = $db->getQuery(true)
            ->select('id')
            ->from('#__menu')
            ->where('menutype = ' . $db->quote('legal'))
            ->where('alias = ' . $db->quote($document['alias']))
            ->where('note = ' . $db->quote($note));
        $db->setQuery($query);
        $id = (int) $db->loadResult();
        $table = new \Joomla\Component\Menus\Administrator\Table\MenuTable($db);
        if ($id) {
            $table->load($id);
        } else {
            $table->setLocation(1, 'last-child');
        }
        $extensionQuery = $db->getQuery(true)->select('extension_id')->from('#__extensions')->where('element = ' . $db->quote('com_content'))->where('type = ' . $db->quote('component'));
        $db->setQuery($extensionQuery);
        $componentId = (int) $db->loadResult();
        $table->bind([
            'menutype' => 'legal', 'title' => $document['title'], 'alias' => $document['alias'],
            'path' => $document['alias'], 'link' => 'index.php?option=com_content&view=article&id=' . $articleId,
            'type' => 'component', 'published' => 1, 'parent_id' => 1, 'level' => 1,
            'component_id' => $componentId, 'access' => 1, 'language' => $language, 'note' => $note,
            'params' => '{}', 'client_id' => 0,
        ]);
        if (!$table->check() || !$table->store()) {
            throw new \RuntimeException('Could not create menu link for ' . $document['title'] . ': ' . $table->getError());
        }
    }

    private function ensureMenuModule($db, string $language): void
    {
        $note = Text::_('PLG_SAMPLEDATA_FAKELEGAL_DOCUMENT_NOTE');
        $id = $this->findId($db, '#__modules', $note);
        $table = new \Joomla\CMS\Table\Module($db);
        if ($id) {
            $table->load($id);
        }
        $table->bind([
            'title' => Text::_('PLG_SAMPLEDATA_FAKELEGAL_MENU_TITLE'), 'note' => $note, 'module' => 'mod_menu',
            'position' => 'footer', 'published' => 1, 'access' => 1, 'showtitle' => 0,
            'params' => json_encode(['menutype' => 'legal', 'base' => 'index.php', 'tag_id' => '', 'class_sfx' => '', 'showAllChildren' => 0, 'layout' => '_:default', 'moduleclass_sfx' => '', 'cache' => 0]),
            'client_id' => 0, 'language' => $language,
        ]);
        if (!$table->check() || !$table->store()) {
            throw new \RuntimeException(Text::_('PLG_SAMPLEDATA_FAKELEGAL_ERROR_MODULE') . ' ' . $table->getError());
        }
        $moduleId = (int) $table->id;
        $query = $db->getQuery(true)->delete('#__modules_menu')->where('moduleid = ' . $moduleId);
        $db->setQuery($query)->execute();
        $query = $db->getQuery(true)->insert('#__modules_menu')->columns(['moduleid', 'menuid'])->values($moduleId . ', 0');
        $db->setQuery($query)->execute();
    }

    private function removeUnselected($db, array $selected): void
    {
        $note = $db->quote(Text::_('PLG_SAMPLEDATA_FAKELEGAL_DOCUMENT_NOTE'));
        $selectedAliases = array_map(static fn ($key) => $db->quote(self::DOCUMENTS[$key]), $selected);
        $notIn = implode(',', $selectedAliases);

        foreach (['#__menu', '#__content'] as $table) {
            $query = $db->getQuery(true)->delete($db->quoteName($table))
                ->where($db->quoteName('note') . ' = ' . $note)
                ->where($db->quoteName('alias') . ' NOT IN (' . $notIn . ')');

            $db->setQuery($query)->execute();
        }
    }

    private function findId($db, string $table, string $note): int
    {
        $query = $db->getQuery(true)->select('id')->from($db->quoteName($table))->where($db->quoteName('note') . ' = ' . $db->quote($note));
        $db->setQuery($query);
        return (int) $db->loadResult();
    }
}
