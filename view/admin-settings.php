<?php

/**
 * Admin settings form template for Auto Sitemap plugin.
 * Expects the following variables to be defined in the including scope:
 * - $L (global language object)
 * - $includePosts
 * - $includeStatic
 * - $changefreq
 * - $priority
 */
?>

<div class="form-group">
    <label><?php echo $L->get('autositemap-option-blogpost-in-sitemap'); ?></label>
    <select name="includePosts" class="form-control">
        <option value="true"<?php echo ($includePosts === 'true' ? ' selected' : ''); ?>><?php echo $L->get('autositemap-option-active'); ?></option>
        <option value="false"<?php echo ($includePosts === 'false' ? ' selected' : ''); ?>><?php echo $L->get('autositemap-option-inactive'); ?></option>
    </select>
</div>

<div class="form-group">
    <label><?php echo $L->get('autositemap-option-imclude-static-pages'); ?></label>
    <select name="includeStaticPages" class="form-control">
        <option value="true"<?php echo ($includeStatic === 'true' ? ' selected' : ''); ?>><?php echo $L->get('autositemap-option-active'); ?></option>
        <option value="false"<?php echo ($includeStatic === 'false' ? ' selected' : ''); ?>><?php echo $L->get('autositemap-option-inactive'); ?></option>
    </select>
</div>

<div class="form-group">
    <label><?php echo $L->get('autositemap-option-changefreq-all-entries'); ?></label>
    <input type="text" name="changefreq" class="form-control" value="<?php echo htmlspecialchars($changefreq, ENT_QUOTES, 'UTF-8'); ?>">
    <p class="text-muted"><?php echo $L->get('autositemap-option-changefreq-all-entries-hint'); ?></p>
</div>

<div class="form-group">
    <label><?php echo $L->get('autositemap-option-priority-all-entries'); ?></label>
    <input type="text" name="priorityDefault" class="form-control" value="<?php echo htmlspecialchars($priority, ENT_QUOTES, 'UTF-8'); ?>">
    <p class="text-muted"><?php echo $L->get('autositemap-option-priority-all-entries-hint'); ?></p>
</div>

<hr>
<h3><?php echo $L->get('autositemap-option-manual-sitemap-generation'); ?></h3>
<p><?php echo $L->get('autositemap-option-manual-sitemap-generation-hint'); ?></p>
<button type="submit" name="magicSitemapRegenerate" value="1" class="btn btn-primary">
    <?php echo $L->get('autositemap-option-generate-sitemap-button'); ?>
</button>
