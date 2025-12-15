<?php

class pluginAutoSitemap extends Plugin
{
    // Plugin Einstellungen, die in der Plugin DB gespeichert werden
    public $dbFields = array(
        'includePosts'       => 'true',
        'includeStaticPages' => 'true',
        'changefreq'         => 'weekly',
        'priorityDefault'    => '0.5'
    );

    // Optional, falls du spaeter Defaults aendern willst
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

    // Wird aufgerufen, nachdem eine Seite erstellt wurde
    public function afterPageCreate($key)
    {
        $this->generateSitemap();
    }

    // Wird aufgerufen, nachdem eine Seite geaendert wurde
    public function afterPageModify($key)
    {
        $this->generateSitemap();
    }

    // Wird aufgerufen, nachdem eine Seite geloescht wurde
    public function afterPageDelete($key)
    {
        $this->generateSitemap();
    }

    // Wird aufgerufen, wenn du im Backend die Plugin Einstellungen speicherst
    public function post()
    {
        // Zuerst Einstellungen speichern (dbFields)
        parent::post();

        // Wurde der manuelle Button gedrueckt?
        if (isset($_POST['magicSitemapRegenerate'])) {
            $this->generateSitemap();
        }
    }

    // HTML Formular fuer die Plugin Einstellungen im Backend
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

        $html  = '<div class="form-group">';
        $html .= '<label>' . $L->get('autositemap-option-blogpost-in-sitemap') . '</label>';
        $html .= '<select name="includePosts" class="form-control">';
        $html .= '<option value="true"' . ($includePosts === 'true' ? ' selected' : '') . '>' . $L->get('autositemap-option-active') . '</option>';
        $html .= '<option value="false"' . ($includePosts === 'false' ? ' selected' : '') . '>' . $L->get('autositemap-option-inactive') . '</option>';
        $html .= '</select>';
        $html .= '</div>';

        $html .= '<div class="form-group">';
        $html .= '<label>' . $L->get('autositemap-option-imclude-static-pages') . '</label>';
        $html .= '<select name="includeStaticPages" class="form-control">';
        $html .= '<option value="true"' . ($includeStatic === 'true' ? ' selected' : '') . '>' . $L->get('autositemap-option-active') . '</option>';
        $html .= '<option value="false"' . ($includeStatic === 'false' ? ' selected' : '') . '>' . $L->get('autositemap-option-inactive') . '</option>';
        $html .= '</select>';
        $html .= '</div>';

        $html .= '<div class="form-group">';
        $html .= '<label>' . $L->get('autositemap-option-changefreq-all-entries') . '</label>';
        $html .= '<input type="text" name="changefreq" class="form-control" value="' . htmlspecialchars($changefreq, ENT_QUOTES, 'UTF-8') . '">';
        $html .= '<p class="text-muted">' . $L->get('autositemap-option-changefreq-all-entries-hint') . '</p>';
        $html .= '</div>';

        $html .= '<div class="form-group">';
        $html .= '<label>' . $L->get('autositemap-option-priority-all-entries') . '</label>';
        $html .= '<input type="text" name="priorityDefault" class="form-control" value="' . htmlspecialchars($priority, ENT_QUOTES, 'UTF-8') . '">';
        $html .= '<p class="text-muted">' . $L->get('autositemap-option-priority-all-entries-hint') . '</p>';
        $html .= '</div>';

        // Manueller Schalter
        $html .= '<hr>';
        $html .= '<h3>' . $L->get('autositemap-option-manual-sitemap-generation') . '</h3>';
        $html .= '<p>' . $L->get('autositemap-option-manual-sitemap-generation-hint') . '</p>';
        $html .= '<button type="submit" name="magicSitemapRegenerate" value="1" class="btn btn-primary">';
        $html .= $L->get('autositemap-option-generate-sitemap-button');
        $html .= '</button>';

        return $html;
    }

    // eigentliche Sitemap Generierung
    protected function generateSitemap()
    {
        global $pages, $site;

        // Einstellungen lesen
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

        // Alle Seiten-Schluessel fuer normale Seiten / Posts laden
        // published + sticky, keine statics
        $items = $pages->getList(1, -1, true);
        if (empty($items) || !is_array($items)) {
            $items = array();
        }

        // Alle Seiten-Schluessel fuer statische Seiten laden (falls erwuenscht)
        $staticItems = array();
        if ($includeStatic) {
            $staticItems = $pages->getList(1, -1, false, true);
            if (empty($staticItems) || !is_array($staticItems)) {
                $staticItems = array();
            }
        }
        

        $urls  = array();
        $seen  = array(); // zur Vermeidung von Duplikaten per URL

        // Startseite immer aufnehmen
        $homeUrl = rtrim($site->url(), '/') . '/';
        $urls[] = array(
            'loc'        => $homeUrl,
            'lastmod'    => date('c'),
            'changefreq' => $changefreq,
            'priority'   => $priority
        );
        $seen[$homeUrl] = true;

        // 1) Alle normalen Seiten / Blogposts
        if ($includePosts && !empty($items)) {
            foreach ($items as $key) {
                $post = new Page($key);
                if ($post === false) {
                    continue;
                }

                $type = $post->type();

                // Nur published oder sticky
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

        // 2) Statische Seiten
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

        // XML bauen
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

        // Sitemap ins Root-Verzeichnis schreiben
        file_put_contents(PATH_ROOT . 'sitemap.xml', $xml);
    }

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
