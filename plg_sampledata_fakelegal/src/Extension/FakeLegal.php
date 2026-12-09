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
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Session\Session;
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
        'copyright' => ['title' => 'Copyright Notice', 'alias' => 'copyright-notice', 'intro' => 'Copyright © 2099 ACME Inc. All rights reserved.', 'body' => '<h2>Ownership</h2><p>All content on this demonstration website, including text, graphics, logos and design elements, is presented as the fictional property of ACME Inc.</p><h2>Permitted use</h2><p>You may view and print material from this website for personal, non-commercial demonstration purposes. No other rights are granted.</p><h2>Contact</h2><p>Questions about this fictional copyright notice may be directed to copyright@example.invalid.</p>'],
        'terms' => ['title' => 'Terms and Conditions', 'alias' => 'terms-and-conditions', 'intro' => 'These fictional terms describe the imaginary relationship between visitors and ACME Inc.', 'body' => '<h2>About these terms</h2><p>These terms apply to your imaginary use of the ACME Inc. demonstration website at www.example.invalid.</p><h2>Using this website</h2><p>You agree to use this demonstration website lawfully and not to interfere with its operation, security or availability.</p><h2>Website information</h2><p>Content is provided for illustrative purposes. ACME Inc. makes no representation that any information is complete, current or suitable for a particular purpose.</p><h2>Intellectual property</h2><p>All fictional branding and content is presented as belonging to ACME Inc. Nothing on this website grants you a licence to use that material.</p><h2>Changes</h2><p>These sample terms may be changed or replaced at any time as part of the website demonstration.</p><h2>Contact</h2><p>ACME Inc. (fictional), 123 Fake Street, Exampletown. Email: legal@example.invalid.</p>'],
        'privacy' => ['title' => 'Privacy Policy', 'alias' => 'privacy-policy', 'intro' => 'This fictional privacy notice describes imaginary data practices for the ACME Inc. demonstration website.', 'body' => '<h2>Who we are</h2><p>ACME Inc. is a fictional organisation. This website is a demonstration and the details in this notice do not describe a real data controller.</p><h2>Information we may collect</h2><p>For demonstration purposes, this example lists contact details submitted through forms, account information, technical log information and basic usage information.</p><h2>How information is used</h2><p>In this fictional example, information may be used to respond to enquiries, operate website features, maintain security and understand how visitors use the site.</p><h2>Sharing information</h2><p>This sample describes hypothetical sharing with hosting, support and analytics providers. It does not identify real service providers or actual processing arrangements.</p><h2>Retention and security</h2><p>This example refers to imaginary retention periods and security measures. It should not be taken as a description of actual practices.</p><h2>Your choices</h2><p>For this fictional example, enquiries can be sent to privacy@example.invalid.</p>'],
        'cookies' => ['title' => 'Cookie Policy', 'alias' => 'cookie-policy', 'intro' => 'A fictional explanation of how cookies might be described on the ACME Inc. demonstration website.', 'body' => '<h2>What are cookies?</h2><p>Cookies are small text files stored by a browser when visiting a website.</p><h2>Types of cookies</h2><p><strong>Essential cookies:</strong> examples used to support core site functions such as navigation and session handling.</p><p><strong>Preference cookies:</strong> examples used to remember display and language choices.</p><p><strong>Analytics cookies:</strong> hypothetical examples used to understand visitor activity.</p><h2>Managing cookies</h2><p>You can manage or remove cookies through your browser settings. The actual cookies used by a real website must be assessed separately.</p><h2>Contact</h2><p>Questions about this fictional policy: cookies@example.invalid.</p>'],
        'impressum' => ['title' => 'Impressum', 'alias' => 'impressum', 'intro' => 'This is a fictional Impressum for a demonstration website. All names, addresses and registration details are invented.', 'body' => '<h2>Provider information</h2><p><strong>ACME Inc.</strong><br>123 Fake Street<br>Exampletown<br>EX4 0XX<br>United Kingdom — fictional details</p><h2>Represented by</h2><p>Alex Example, Managing Director (fictional).</p><h2>Contact</h2><p>Telephone: +00 0000 000000<br>Email: impressum@example.invalid</p><h2>Register details</h2><p>Fictional registration authority: Example Register Office<br>Registration number: NOT-A-REAL-COMPANY</p><h2>VAT identification</h2><p>Not applicable — fictional sample information.</p>'],
        'disclaimer' => ['title' => 'Website Disclaimer', 'alias' => 'website-disclaimer', 'intro' => 'A fictional disclaimer explaining the illustrative nature of information on the ACME Inc. website.', 'body' => '<h2>Demonstration content</h2><p>This website and all information displayed on it are fictional and provided solely to demonstrate website layout and functionality.</p><h2>Accuracy</h2><p>Names, addresses, prices, statements and other details may be invented and should not be relied upon.</p><h2>External links</h2><p>Any external destinations mentioned in sample content are illustrative only. A link does not imply endorsement.</p><h2>No professional advice</h2><p>Nothing on this website is legal, financial, technical or other professional advice.</p>'],
        'accessibility' => ['title' => 'Accessibility Statement', 'alias' => 'accessibility-statement', 'intro' => 'A fictional accessibility statement for the ACME Inc. demonstration website.', 'body' => '<h2>Our commitment</h2><p>ACME Inc. (a fictional organisation) aims to make this demonstration website usable by as many people as possible.</p><h2>Accessibility features</h2><p>This sample statement describes illustrative efforts such as semantic page structure, keyboard access, readable text and sufficient colour contrast. It does not certify that the website meets any accessibility standard.</p><h2>Feedback</h2><p>Tell our imaginary accessibility team about a difficulty at accessibility@example.invalid.</p><h2>Statement review</h2><p>This fictional statement was last reviewed on 1 January 2099.</p>'],
        'returns' => ['title' => 'Returns and Refunds Policy', 'alias' => 'returns-and-refunds', 'intro' => 'Fictional returns information for the imaginary ACME Inc. online shop.', 'body' => '<h2>Starting a return</h2><p>In this example, customers can request a return by contacting returns@example.invalid within 30 fictional days of receiving an order.</p><h2>Condition of returned items</h2><p>Items should be unused and returned with their original packaging, unless the imaginary support team agrees otherwise.</p><h2>Refunds</h2><p>Approved example refunds are shown as being returned to the original payment method within 10 imaginary business days.</p><h2>Exceptions</h2><p>This sample lists personalised and perishable goods as examples of products that may have different return arrangements.</p>'],
        'shipping' => ['title' => 'Shipping Policy', 'alias' => 'shipping-policy', 'intro' => 'Fictional delivery information for the imaginary ACME Inc. online shop.', 'body' => '<h2>Order processing</h2><p>Example orders are shown as being prepared within two imaginary business days.</p><h2>Delivery options</h2><p>Standard demonstration delivery: 3–5 fictional business days. Express demonstration delivery: 1–2 fictional business days.</p><h2>Delivery charges</h2><p>Standard delivery: £4.99 (illustrative only). Express delivery: £9.99 (illustrative only).</p><h2>Tracking</h2><p>Where an imaginary tracking service is available, a demonstration tracking link would be sent by email.</p><h2>Delays</h2><p>Delivery estimates are examples and are not promises of actual delivery.</p>'],
        'community' => ['title' => 'Community Guidelines', 'alias' => 'community-guidelines', 'intro' => 'Fictional participation guidelines for the ACME Inc. demonstration community.', 'body' => '<h2>Be respectful</h2><p>Treat other members with courtesy. Harassment, threats, discrimination and personal attacks are not acceptable.</p><h2>Keep contributions relevant</h2><p>Post in the appropriate area and make contributions useful to the discussion.</p><h2>Protect privacy</h2><p>Do not publish personal information about yourself or others without permission.</p><h2>No spam or unlawful content</h2><p>Do not use the community to distribute spam, malware, misleading material or content that breaks the law.</p><h2>Moderation</h2><p>Moderators of this fictional community may edit or remove contributions that breach these example guidelines.</p>'],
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
            $selected = array_values(array_intersect(array_unique($selected), array_keys(self::DOCUMENTS)));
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
        $created = 0;
        foreach ($selected as $key) {
            $document = self::DOCUMENTS[$key];
            $articleId = $this->ensureArticle($db, $key, $document, $categoryId);
            $this->ensureMenuItem($db, $key, $document, $articleId);
            $created++;
        }
        $this->removeUnselected($db, $selected);
        $this->ensureMenuModule($db);
        return $created;
    }

    private function ensureCategory($db): int
    {
        $id = $this->findId($db, '#__categories', self::MARKER);
        $table = new \Joomla\CMS\Table\CategoryTable($db);
        if ($id) {
            $table->load($id);
        } else {
            $table->setLocation(1, 'last-child');
        }
        $table->bind(['title' => 'Legal Documents', 'alias' => 'legal-documents', 'extension' => 'com_content', 'description' => 'Fictional legal and informational sample documents.', 'published' => 1, 'access' => 1, 'language' => '*', 'note' => self::MARKER, 'params' => '{}', 'metadata' => '{}']);
        if (!$table->check() || !$table->store()) {
            throw new \RuntimeException(Text::_('PLG_SAMPLEDATA_FAKELEGAL_ERROR_CATEGORY') . ' ' . $table->getError());
        }
        return (int) $table->id;
    }

    private function ensureArticle($db, string $key, array $document, int $categoryId): int
    {
        $note = self::MARKER . ':' . $key;
        $id = $this->findId($db, '#__content', $note);
        $table = new \Joomla\Component\Content\Administrator\Table\ArticleTable($db);
        if ($id) {
            $table->load($id);
        }
        $warning = '<div class="alert alert-warning"><strong>FICTIONAL SAMPLE CONTENT.</strong> This document is generated for demonstration purposes only. It is not a real legal document and must not be used as such.</div>';
        $now = Factory::getDate()->toSql();
        $table->bind([
            'title' => $document['title'], 'alias' => $document['alias'],
            'introtext' => $warning . '<p>' . $document['intro'] . '</p>',
            'fulltext' => $document['body'] . '<p><em>Fictional details: ACME Inc., 123 Fake Street, Exampletown, www.example.invalid. Email: legal@example.invalid.</em></p>',
            'state' => 1, 'catid' => $categoryId, 'created' => $now,
            'created_by' => (int) $this->getApplication()->getIdentity()->id,
            'modified' => $now, 'modified_by' => (int) $this->getApplication()->getIdentity()->id,
            'access' => 1, 'language' => '*', 'note' => $note,
            'attribs' => '{}', 'metadata' => '{}', 'urls' => '{}', 'images' => '{}',
        ]);
        if (!$table->check() || !$table->store()) {
            throw new \RuntimeException('Could not save ' . $document['title'] . ': ' . $table->getError());
        }
        return (int) $table->id;
    }

    private function ensureMenu($db): void
    {
        $query = $db->getQuery(true)->select('id')->from('#__menu_types')->where('menutype = ' . $db->quote('legal'));
        $db->setQuery($query);
        if ((int) $db->loadResult()) {
            return;
        }
        $query = $db->getQuery(true)->insert('#__menu_types')->columns(['menutype', 'title', 'description'])->values($db->quote('legal') . ', ' . $db->quote('Legal') . ', ' . $db->quote('Generated fictional legal document links.'));
        $db->setQuery($query)->execute();
    }

    private function ensureMenuItem($db, string $key, array $document, int $articleId): void
    {
        $note = self::MARKER . ':' . $key;
        $id = $this->findId($db, '#__menu', $note);
        $table = new \Joomla\CMS\Table\MenuTable($db);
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
            'component_id' => $componentId, 'access' => 1, 'language' => '*', 'note' => $note,
            'params' => '{}', 'client_id' => 0,
        ]);
        if (!$table->check() || !$table->store()) {
            throw new \RuntimeException('Could not create menu link for ' . $document['title'] . ': ' . $table->getError());
        }
    }

    private function ensureMenuModule($db): void
    {
        $id = $this->findId($db, '#__modules', self::MARKER);
        $table = new \Joomla\CMS\Table\ModuleTable($db);
        if ($id) {
            $table->load($id);
        }
        $table->bind([
            'title' => 'Legal', 'note' => self::MARKER, 'module' => 'mod_menu',
            'position' => 'footer', 'published' => 1, 'access' => 1, 'showtitle' => 0,
            'params' => json_encode(['menutype' => 'legal', 'base' => 'index.php', 'tag_id' => '', 'class_sfx' => '', 'showAllChildren' => 0, 'layout' => '_:default', 'moduleclass_sfx' => '', 'cache' => 0]),
            'client_id' => 0, 'language' => '*',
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
        $selectedNotes = array_map(static fn ($key) => $db->quote(self::MARKER . ':' . $key), $selected);
        $notIn = implode(',', $selectedNotes);
        foreach (['#__menu', '#__content'] as $table) {
            $query = $db->getQuery(true)->delete($db->quoteName($table))
                ->where($db->quoteName('note') . ' LIKE ' . $db->quote(self::MARKER . ':%'))
                ->where($db->quoteName('note') . ' NOT IN (' . $notIn . ')');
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
