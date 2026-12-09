<?php

/**
 * @package   Logtivity
 * @author    PublishPress <help@publishpress.com>
 * @copyright 2024-2026 PublishPress. All rights reserved
 * @license   https://www.gnu.org/licenses/gpl.html GNU/GPL
 *
 * This file is part of PublishPress Activity.
 *
 * PublishPress Activity is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 2 of the License, or
 * (at your option) any later version.
 *
 * PublishPress Activity is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with PublishPress Activity.  If not, see <https://www.gnu.org/licenses/>.
 */

class Logtivity_Term extends Logtivity_Abstract_Logger
{
    /**
     * @var string[]
     */
    protected array $ignoreTaxonomies = [
        'nav_menu',
    ];

    /**
     * @var WP_Term[]
     */
    public array $terms = [];

    /**
     * @var array[]
     */
    public array $metas = [];

    /**
     * @inheritDoc
     */
    protected function registerHooks(): void
    {
        add_action('edit_term', [$this, 'saveOriginalData'], 10, 3);
        add_action('saved_term', [$this, 'saved_term'], 10, 5);
        add_action('delete_term', [$this, 'delete_term'], 10, 5);
    }

    /**
     * @param int    $termId
     * @param int    $ttId
     * @param string $taxonomy
     *
     * @return void
     */
    public function saveOriginalData($termId, $ttId, $taxonomy): void
    {
        if ($this->shouldIgnoreTaxonomy($taxonomy) == false) {
            $term = get_term($termId, $taxonomy);

            if ($term && $term instanceof WP_Term) {
                $this->terms[$termId] = get_object_vars($term);
                $this->metas[$termId] = $this->getMetadata('term', $termId);
            }
        }
    }

    /**
     * @param int    $termId
     * @param int    $ttId
     * @param string $taxonomy
     * @param bool   $update
     *
     * @return void
     */
    public function saved_term($termId, $ttId, $taxonomy, $update): void
    {
        if ($this->shouldIgnoreTaxonomy($taxonomy) == false) {
            $term = get_term($termId, $taxonomy);
            if ($term && $term instanceof WP_Term) {
                $term = get_object_vars($term);
            }
            $term    = $term ?: [];
            $oldTerm = $this->terms[$termId] ?? [];

            $meta    = $this->sanitizeDataFields($this->getMetadata('term', $termId));
            $oldMeta = $this->sanitizeDataFields($this->metas[$termId] ?? []);

            $termChanges = logtivity_diff($oldTerm, $term);
            $metaChanges = logtivity_diff($oldMeta, $meta);

            if ($termChanges || $metaChanges) {
                Logtivity::log('Term ' . ($update ? 'Updated' : 'Created'))
                    ->setContext($taxonomy)
                    ->addMeta('Term ID', $term['term_id'])
                    ->addMeta('Name', $term['name'])
                    ->addMeta('Slug', $term['slug'])
                    ->addMeta('Edit', get_edit_term_link($termId))
                    ->addChanges($termChanges)
                    ->addChanges($metaChanges)
                    ->send();
            }
        }
    }

    /**
     * @param int     $termId
     * @param int     $ttId
     * @param string  $taxonomy
     * @param WP_Term $term
     *
     * @return void
     */
    public function delete_term($termId, $ttId, $taxonomy, $term): void
    {
        if ($this->shouldIgnoreTaxonomy($taxonomy) == false) {
            Logtivity::log()
                ->setAction('Term Deleted')
                ->setContext($taxonomy)
                ->addMeta('Term ID', $term->term_id)
                ->addMeta('Name', $term->name)
                ->addMeta('Slug', $term->slug)
                ->send();
        }
    }

    /**
     * Integration loggers add the taxonomies their plugin uses for internal
     * records with the logtivity_ignored_taxonomies filter. It is applied here
     * rather than when hooks are registered because integrations load after the
     * core loggers.
     *
     * @param string $taxonomy
     *
     * @return bool
     */
    protected function shouldIgnoreTaxonomy($taxonomy): bool
    {
        $ignoreTaxonomies = (array)apply_filters('logtivity_ignored_taxonomies', $this->ignoreTaxonomies);

        return in_array($taxonomy, $ignoreTaxonomies, true);
    }
}

new Logtivity_Term();
