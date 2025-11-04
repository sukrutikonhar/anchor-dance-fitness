# Stripe Payment Gateway Setup Guide
## Anchor Dance & Fitness

### 🚀 Quick Setup Checklist

- [ ] Install Composer dependencies
- [ ] Set up database tables
- [ ] Configure Stripe keys
- [ ] Test payment flow
- [ ] Set up webhook endpoint

---

## 1. Install Dependencies

### Install Composer (if not already installed)
```bash
# Download and install Composer
curl -sS https://getcomposer.org/installer | php
mv composer.phar /usr/local/bin/composer
```

### Install Stripe PHP SDK
```bash
cd /path/to/your/dance-fitness/project
composer install
```

---

## 2. Database Setup

### Create Database Tables
1. Access your MySQL database
2. Run the SQL commands from `database_schema.sql`:

```sql
-- Copy and paste the contents of database_schema.sql into your MySQL client
-- This will create the necessary tables for payment tracking
```

### Database Configuration
Update `config.php` with your database credentials:
```php
define('DB_HOST', 'your_database_host');
define('DB_NAME', 'your_database_name');
define('DB_USER', 'your_database_username');
define('DB_PASS', 'your_database_password');
```

---

## 3. Stripe Configuration

### Get Stripe API Keys
1. Sign up at [stripe.com](https://stripe.com)
2. Go to Developers > API Keys
3. Copy your **Publishable Key** and **Secret Key**

### Update Configuration
Edit `config.php`:
```php
// Replace with your actual Stripe keys
define('STRIPE_SECRET_KEY', 'sk_test_your_secret_key_here');
define('STRIPE_PUBLISHABLE_KEY', 'pk_test_your_publishable_key_here');

// Update your website URL
define('WEBSITE_URL', 'https://yourdomain.com/dance-fitness/');
```

### Update Payment Form
Edit `payment.html` and replace the Stripe publishable key:
```javascript
const stripe = Stripe('pk_test_your_publishable_key_here');
```

---

## 4. Webhook Setup

### Create Webhook Endpoint
1. Go to Stripe Dashboard > Developers > Webhooks
2. Click "Add endpoint"
3. Set URL to: `https://yourdomain.com/dance-fitness/stripe-webhook.php`
4. Select these events:
   - `checkout.session.completed`
   - `payment_intent.succeeded`
   - `payment_intent.payment_failed`
   - `checkout.session.expired`

### Update Webhook Secret
1. Copy the webhook signing secret
2. Update `stripe-webhook.php`:
```php
$endpoint_secret = 'whsec_your_webhook_secret_here';
```

---

## 5. File Structure

Your project should now have these files:
```
dance-fitness/
├── payment.html              # Main payment form
├── create-payment-intent.php # Creates Stripe checkout session
├── payment-success.php       # Success page
├── payment-failure.php       # Failure page
├── stripe-webhook.php        # Webhook handler
├── database.php              # Database connection class
├── config.php                # Configuration file
├── admin-payments.php        # Admin panel
├── payment-details.php       # Payment details page
├── database_schema.sql       # Database schema
├── vendor/                   # Composer dependencies
└── composer.json             # Composer configuration
```

---

## 6. Testing

### Test Cards (Stripe Test Mode)
Use these test card numbers:

**Successful Payment:**
- Card: `4242 4242 4242 4242`
- Expiry: Any future date
- CVC: Any 3 digits

**Declined Payment:**
- Card: `4000 0000 0000 0002`
- Expiry: Any future date
- CVC: Any 3 digits

### Test Process
1. Fill out the payment form
2. Use test card details
3. Complete payment
4. Check admin panel for payment record
5. Verify email confirmation

---

## 7. Admin Panel

### Access Admin Panel
1. Navigate to `admin-payments.php`
2. Login with password: `admin123` (change this!)
3. View payment records and statistics

### Change Admin Password
Edit `admin-payments.php`:
```php
$admin_password = 'your_secure_password_here';
```

---

## 8. Production Deployment

### Security Checklist
- [ ] Change admin password
- [ ] Use production Stripe keys
- [ ] Enable HTTPS
- [ ] Set up proper error logging
- [ ] Configure email settings
- [ ] Test webhook endpoint

### Environment Variables (Recommended)
For better security, use environment variables:
```php
// In config.php
define('STRIPE_SECRET_KEY', $_ENV['STRIPE_SECRET_KEY']);
define('STRIPE_PUBLISHABLE_KEY', $_ENV['STRIPE_PUBLISHABLE_KEY']);
```

---

## 9. Troubleshooting

### Common Issues

**Payment form not working:**
- Check browser console for JavaScript errors
- Verify Stripe publishable key is correct
- Ensure HTTPS is enabled

**Database connection failed:**
- Check database credentials in `config.php`
- Verify database server is running
- Ensure tables are created

**Webhook not receiving events:**
- Check webhook URL is accessible
- Verify webhook secret is correct
- Check server error logs

**Email not sending:**
- Configure PHP mail settings
- Check server SMTP configuration
- Verify email addresses are valid

### Debug Mode
Enable debug logging by adding to `config.php`:
```php
ini_set('display_errors', 1);
error_reporting(E_ALL);
```

---

## 10. Support

### Stripe Documentation
- [Stripe PHP SDK](https://stripe.com/docs/api/php)
- [Stripe Checkout](https://stripe.com/docs/checkout)
- [Webhooks](https://stripe.com/docs/webhooks)

### Contact
For technical support:
- Email: info@anchorsports.se
- Check server error logs for detailed error messages

---

## 🎉 You're All Set!

Your Stripe payment gateway is now fully integrated with:
- ✅ Secure payment processing
- ✅ Database logging
- ✅ Email notifications
- ✅ Admin panel
- ✅ Webhook handling
- ✅ Error handling

Test thoroughly before going live!
