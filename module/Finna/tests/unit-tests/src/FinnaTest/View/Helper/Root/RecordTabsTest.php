<?php

/**
 * RecordTabs Helper Test Class.
 *
 * PHP version 8
 *
 * Copyright (C) The National Library of Finland 2026.
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License version 2,
 * as published by the Free Software Foundation.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program; if not, see
 * <https://www.gnu.org/licenses/>.
 *
 * @category VuFind
 * @package  Tests
 * @author   Juha Luoma <juha.luoma@helsinki.fi>
 * @license  https://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development:testing:unit_tests Wiki
 */

namespace FinnaTest\View\Helper\Root;

use Finna\RecordTab\TabManager;
use Laminas\View\Renderer\PhpRenderer;
use VuFind\RecordDriver\DefaultRecord;
use VuFind\RecordTab\AbstractBase;

/**
 * RecordTabs Helper Test Class.
 *
 * @category VuFind
 * @package  Tests
 * @author   Juha Luoma <juha.luoma@helsinki.fi>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development:testing:unit_tests Wiki
 */
class RecordTabsTest extends \PHPUnit\Framework\TestCase
{
    protected array $defaultTabs = [
        'RecordTabs' => [
            'VuFind\RecordDriver\AbstractBase' => [
                'tabs' => [
                    'foo' => 'bar',
                ],
                'defaultTab' => null,
            ],
            'VuFind\RecordDriver\EDS' => [
                'tabs' => [
                    'xyzzy' => 'yzzyx',
                    'zip' => 'line',
                ],
                'defaultTab' => 'zip',
                'backgroundLoadedTabs' => ['xyzzy'],
            ],
        ],
    ];

    /**
     * Test getTabs method.
     *
     * @return void
     */
    public function testGetTabs()
    {
        // Your test code here
        $tabManager = $this->getTabManager();
        $helper = $this->getRecordTabsHelper($this->defaultTabs, $tabManager);
        $this->assertInstanceOf(\Finna\View\Helper\Root\RecordTabs::class, $helper);
        $mockedTabs = $this->getRecordTabs(['details', 'usercomments']);
        $driver = $this->getDriver();
        $tabs = $helper->getTabs($driver, $mockedTabs, 'details');
        $this->assertEquals(
            [
                'details' => [
                    'description' => '',
                    'buttonAttributes' => [
                        'aria-label' => 'Translated:Staff View',
                    ],
                    'visible' => true,
                    'content' => 'Content for a tab',
                    'paneAttributes' => [
                        'class' => 'record-tab-pane',
                        'data-tab-url' => 'tab-url-from-record-linker-test.123-details',
                        'data-ajax-url' => 'tab-url-from-record-linker-test.123-AjaxTab',
                        'data-init' => true,
                    ],
                    'icon' => [
                        'name' => 'staff-view',
                        'class' => 'staff-view-icon',
                    ],
                ],
                'usercomments' => [
                    'description' => 'Description for: usercomments',
                    'buttonAttributes' => [
                        'class' => 'record-tab-button',
                    ],
                    'visible' => true,
                    'content' => 'Content for a tab',
                    'paneAttributes' => [
                        'class' => 'record-tab-pane',
                        'data-tab-url' => 'tab-url-from-record-linker-test.123-usercomments',
                        'data-ajax-url' => 'tab-url-from-record-linker-test.123-AjaxTab',
                        'data-init' => true,
                    ],
                    'count' => 2,
                ],
            ],
            $tabs
        );
    }

    /**
     * Get a mocked TabManager instance.
     *
     * @return TabManager
     */
    protected function getTabManager()
    {
        $tabManager = $this->createMock(TabManager::class);
        $tabManager->method('getBackgroundTabNames')->willReturn([]);
        return $tabManager;
    }

    /**
     * Get mocked record driver.
     *
     * @return DefaultRecord
     */
    protected function getDriver()
    {
        $driver = $this->createMock(DefaultRecord::class);
        $driver->method('getUniqueId')->willReturn('test.123');
        return $driver;
    }

    /**
     * Get mocked record tabs array containing objects presenting each tab.
     *
     * @param array $tabs Tabs to mock.
     *
     * @return array Mocked record tabs.
     */
    protected function getRecordTabs($tabs = ['details', 'holdings'])
    {
        $result = [];
        foreach ($tabs as $tab) {
            $mockedAbstractTab = $this->createMock(AbstractBase::class);
            $mockedAbstractTab->method('getDescription')->willReturn('Description for: ' . $tab);
            $mockedAbstractTab->method('isVisible')->willReturn(true);
            $result[$tab] = $mockedAbstractTab;
        }
        return $result;
    }

    /**
     * Get a mocked RecordTabs helper instance.
     *
     * @param array           $config     Main configuration.
     * @param TabManager|null $tabManager Optional TabManager instance.
     *
     * @return \Finna\View\Helper\Root\RecordTabs
     */
    protected function getRecordTabsHelper(array $config = [], ?TabManager $tabManager = null)
    {
        $recordLinkerPlugin = $this->createMock(\VuFind\View\Helper\Root\RecordLinker::class);
        $recordLinkerPlugin->method('getTabUrl')->willReturnCallback(
            function ($driver, $tab = null, $query = [], $options = []) {
                return 'tab-url-from-record-linker-' . $driver->getUniqueId() . '-' . ($tab ?? 'null');
            }
        );
        $recordPlugin = $this->createMock(\VuFind\View\Helper\Root\Record::class);
        $recordPlugin->method('getTab')->willReturn('Content for a tab');
        $recordPlugin->method('getComments')->willReturn(['Comment 1', 'Comment 2']);
        $recordPlugin->method('__invoke')->willReturn($recordPlugin);

        $translatorPlugin = function ($string) {
            return 'Translated:' . $string;
        };

        $pluginMap = [
            ['recordLinker', $recordLinkerPlugin],
            ['record', $recordPlugin],
            ['translate', $translatorPlugin],
        ];
        $viewMock = $this->createMock(PhpRenderer::class);
        $viewMock->method('__call')->willReturnCallback(
            function ($name, $arguments = []) use ($recordLinkerPlugin, $recordPlugin) {
                if ($name === 'recordLinker') {
                    return $recordLinkerPlugin;
                } elseif ($name === 'record') {
                    return $recordPlugin;
                }
                return null;
            }
        );
        $viewMock->method('plugin')->willReturnMap($pluginMap);

        $recordTabsHelper = $this->getMockBuilder(\Finna\View\Helper\Root\RecordTabs::class)
            ->setConstructorArgs([$config, $tabManager])
            ->onlyMethods(['getView'])->getMock();

        $recordTabsHelper->method('getView')->willReturn($viewMock);
        return $recordTabsHelper;
    }
}
