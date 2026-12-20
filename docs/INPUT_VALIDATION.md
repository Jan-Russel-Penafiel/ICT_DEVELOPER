# Portal input validation

The shared layout loads public/assets/js/form-validation.js. Put native constraints such as required, maxlength, min, max and step on the control. Keep optional controls optional and disable inactive fieldsets. The submit listener checks related fields before AJAX and confirmation handlers run.

PortalInputFilter checks input types before controllers read them. Keep structured inputs in sync with their dedicated validators. PortalRules provides CodeIgniter rules for fields shared across public and staff forms. Controllers still validate required fields, permissions and allowed actions. Services verify ownership, record state and registration windows.

- Phone numbers allow 3 to 15 digits, including campus extensions. Reset contacts also accept email addresses.
- Student numbers can contain letters, digits, spaces, periods, slashes, underscores and hyphens. Include at least one digit.
- Registration links accept a starting year or consecutive school years. Closing time must follow opening time. Release cannot precede the opening day.
- Fees and acquisition costs allow up to eight whole digits and two decimal places. Release offsets allow 0 to 120 whole months.
- The staff creation endpoint requires matching password and password confirmation fields.

Run the validation tests from the project root.

    php vendor/bin/phpunit --no-coverage --filter PortalInputTest
    node --test tests/js/form-validation.test.cjs

In a browser, try an invalid phone number, then select Others without a description. Correct both and confirm the form proceeds. Repeat on a test database with JavaScript disabled to check server feedback.
