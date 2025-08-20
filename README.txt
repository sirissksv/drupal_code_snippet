# INV Serial Tracker

A custom Drupal module to search and display serial number tracking information for old invoices from OnBase and EBS systems.

## Features

- Serial number inquiry form for products manufactured before and after October 3, 2005.
- Integration with OnBase and EBS for retrieving invoice and serial number details.
- Configurable connection settings via the admin config form.
- Encryption for sensitive URL parameters.
- Custom Twig filters and theme templates for displaying results.
- Error handling and logging for external service connections.

## Installation

1. Copy the `test_serial_tracker` directory to your Drupal installation's `modules/custom` directory.
2. Enable the module via the Drupal admin interface or with Drush:
   ```sh
   drush en test_serial_tracker
   ```
3. Configure the module at `/admin/config/serial-inquiry-config-form`.

## Configuration

- Go to **Configuration > Development > Serial config form** or visit `/admin/config/serial-inquiry-config-form`.
- Enter the required OnBase and EBS connection details.
- Set block IDs for custom messages and error handling.

## Usage

- Access the serial inquiry form at `/serial-inquiry`.
- Enter a serial number to search for invoice and product details.
- Switch between "before" and "after" October 3, 2005, using the provided links.

## File Structure

- `src/Controller/` - Controllers for handling routes and AJAX requests.
- `src/Form/` - Forms for inquiry and configuration.
- `src/Service/` - Service classes for OnBase, EBS, and encryption logic.
- `src/Twig/` - Custom Twig extensions.
- `templates/` - Twig templates for rendering output.
- `style/` - CSS styles.
- `js/` - JavaScript for autocomplete and UI enhancements.
- `config/install/` - Default configuration files.

## Dependencies

- Drupal 8.8 or higher.
- [twig_tweak](https://www.drupal.org/project/twig_tweak) module.

## License

This project is licensed under the MIT License.

---

For questions or support, contact the module maintainer.