INSERT IGNORE INTO `sys_options` (`Name`, `VALUE`, `kateg`, `desc`, `Type`, `check`, `err_text`, `order_in_kateg`, `AvailableValues`) VALUES
('theme_header_bar_image', '', 13, 'Header bar image (path or address). The image repeats across the bar. Leave empty for no image', 'text', '', '', 90, ''),
('theme_header_bar_color', '', 13, 'Header bar colour (for example #ffffff). Leave empty to keep the template colour', 'text', '', '', 100, ''),
('theme_body_color', '', 13, 'Page background colour (for example #f0f0f0). Leave empty to keep the template colour', 'text', '', '', 110, ''),
('theme_link_color', '', 13, 'Link colour (for example #0066cc). Leave empty to keep the template colour', 'text', '', '', 120, '');
