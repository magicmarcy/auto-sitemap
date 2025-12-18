<?php

/**
 * MIT License
 *
 * Copyright (c) 2025 magicmarcy
 *
 * Permission is hereby granted, free of charge, to any person obtaining a copy
 * of this software and associated documentation files (the "Software"), to deal
 * in the Software without restriction, including without limitation the rights
 * to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
 * copies of the Software, and to permit persons to whom the Software is
 * furnished to do so, subject to the following conditions:
 *
 * The above copyright notice and this permission notice shall be included in all
 * copies or substantial portions of the Software.
 *
 * THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
 * IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
 * FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
 * AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
 * LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
 * OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
 * SOFTWARE.
 */

/**
 * Auto Sitemap plugin for Bludit that generates and maintains sitemap.xml.
 */
class pluginAutoSitemap extends Plugin
{
    /**
     * Default plugin configuration values persisted by Bludit.
     *
     * @var array<string, string>
     */
    public $dbFields = array(
        'includePosts'       => 'true',
        'includeStaticPages' => 'true',
        'changefreq'         => 'weekly',
        'priorityDefault'    => '0.5'
    );

    /**
     * Ensure default configuration is present when values are missing.
     *
     * @return void
     */
    public function init()
    {
        if ($this->getValue('includePosts') === '') {
            $this->db['includePosts'] = 'true';
        }
        if ($this->getValue('includeStaticPages') === '') {
            $this->db['includeStaticPages'] = 'true';
        }
        if ($this->getValue('changefreq') === '') {
            $this->db['changefreq'] = 'weekly';
        }
        if ($this->getValue('priorityDefault') === '') {
            $this->db['priorityDefault'] = '0.5';
        }
    }

    /**
     * Regenerate sitemap after a page is created.
     *
     * @param string $key Page key for the created page.
     *
     * @return void
     */
    public function afterPageCreate($key)
    {
        $this->generateSitemap();
    }

    /**
     * Regenerate sitemap after a page is modified.
     *
     * @param string $key Page key for the modified page.
     *
     * @return void
     */
    public function afterPageModify($key)
    {
        $this->generateSitemap();
    }

    /**
     * Regenerate sitemap after a page is deleted.
     *
     * @param string $key Page key for the deleted page.
     *
     * @return void
     */
    public function afterPageDelete($key)
    {
        $this->generateSitemap();
    }

    /**
     * Persist settings and optionally trigger manual sitemap generation.
     *
     * @return void
     */
    public function post()
    {
        parent::post();

        if (isset($_POST['magicSitemapRegenerate'])) {
            $this->generateSitemap();
        }
    }

    /**
     * Render the settings form for the plugin in the admin interface.
     *
     * @return string HTML markup for the settings form.
     */
    public function form()
    {
        global $L;

        $includePosts = $this->getValue('includePosts');
        if ($includePosts === '') {
            $includePosts = 'true';
        }

        $includeStatic = $this->getValue('includeStaticPages');
        if ($includeStatic === '') {
            $includeStatic = 'true';
        }

        $changefreq = $this->getValue('changefreq');
        if ($changefreq === '') {
            $changefreq = 'weekly';
        }

        $priority = $this->getValue('priorityDefault');
        if ($priority === '') {
            $priority = '0.5';
        }

        $viewPath = __DIR__ . '/view/admin-settings.php';
        if (!file_exists($viewPath)) {
            return '';
        }

        ob_start();
        include $viewPath;
        return ob_get_clean();
    }

    /**
     * Build and write sitemap.xml based on current site content and settings.
     *
     * @return void
     */
    protected function generateSitemap()
    {
        global $pages, $site;

        $includePosts  = ($this->getValue('includePosts') !== 'false');
        $includeStatic = ($this->getValue('includeStaticPages') !== 'false');

        $changefreq = $this->getValue('changefreq');
        if (empty($changefreq)) {
            $changefreq = 'weekly';
        }

        $priority = $this->getValue('priorityDefault');
        if (empty($priority)) {
            $priority = '0.5';
        }

        // Load all keys for published and sticky pages (posts).
        $items = $pages->getList(1, -1, true);
        if (empty($items) || !is_array($items)) {
            $items = array();
        }

        // Load all keys for static pages when requested.
        $staticItems = array();
        if ($includeStatic) {
            $staticItems = $pages->getList(1, -1, false, true);
            if (empty($staticItems) || !is_array($staticItems)) {
                $staticItems = array();
            }
        }

        $urls  = array();
        $seen  = array(); // Prevent duplicate URLs.

        // Always include the homepage.
        $homeUrl = rtrim($site->url(), '/') . '/';
        $urls[] = array(
            'loc'        => $homeUrl,
            'lastmod'    => date('c'),
            'changefreq' => $changefreq,
            'priority'   => $priority
        );
        $seen[$homeUrl] = true;

        // Include regular pages and blog posts.
        if ($includePosts && !empty($items)) {
            foreach ($items as $key) {
                $post = new Page($key);
                if ($post === false) {
                    continue;
                }

                $type = $post->type();

                // Only published or sticky entries belong in the sitemap.
                if ($type !== 'published' && $type !== 'sticky') {
                    continue;
                }

                $loc = $post->permalink();
                if (isset($seen[$loc])) {
                    continue;
                }

                $dateRaw   = method_exists($post, 'dateRaw') ? $post->dateRaw() : $post->date();
                $timestamp = strtotime($dateRaw);
                $lastmod   = $timestamp ? date('c', $timestamp) : date('c');

                $urls[] = array(
                    'loc'        => $loc,
                    'lastmod'    => $lastmod,
                    'changefreq' => $changefreq,
                    'priority'   => $priority
                );
                $seen[$loc] = true;
            }
        }

        // Include static pages.
        if ($includeStatic && !empty($staticItems)) {
            foreach ($staticItems as $key) {
                $page = new Page($key);
                if ($page === false) {
                    continue;
                }

                $loc = $page->permalink();
                if (isset($seen[$loc])) {
                    continue;
                }

                $dateRaw   = method_exists($page, 'dateRaw') ? $page->dateRaw() : $page->date();
                $timestamp = strtotime($dateRaw);
                $lastmod   = $timestamp ? date('c', $timestamp) : date('c');

                $urls[] = array(
                    'loc'        => $loc,
                    'lastmod'    => $lastmod,
                    'changefreq' => $changefreq,
                    'priority'   => $priority
                );
                $seen[$loc] = true;
            }
        }

        $xml  = '<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL;
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . PHP_EOL;

        foreach ($urls as $url) {
            $xml .= "\t<url>" . PHP_EOL;
            $xml .= "\t\t<loc>" . htmlspecialchars($url['loc'], ENT_XML1, 'UTF-8') . "</loc>" . PHP_EOL;
            $xml .= "\t\t<lastmod>" . $url['lastmod'] . "</lastmod>" . PHP_EOL;
            $xml .= "\t\t<changefreq>" . $url['changefreq'] . "</changefreq>" . PHP_EOL;
            $xml .= "\t\t<priority>" . $url['priority'] . "</priority>" . PHP_EOL;
            $xml .= "\t</url>" . PHP_EOL;
        }

        $xml .= '</urlset>' . PHP_EOL;

        file_put_contents(PATH_ROOT . 'sitemap.xml', $xml);
    }

    /**
     * Display link in admin sidebar for quick access to plugin settings.
     *
     * @return string HTML anchor element for the sidebar.
     */
    public function adminSidebar()
    {
      $pluginName = Text::lowercase(__CLASS__);
      $url = HTML_PATH_ADMIN_ROOT . 'configure-plugin/pluginAutoSitemap';

      $html  = '<a class="nav-link" href="' . $url . '">';
      $html .= 'Auto Sitemap';
      $html .= '</a>';

      return $html;
    }
}
