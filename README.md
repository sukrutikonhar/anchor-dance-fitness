# Anchor Dance & Fitness Website

A modern, responsive website for Anchor Dance & Fitness built with Bootstrap 5.3+ and custom CSS/JavaScript.

## 🎨 Design Features

- **Primary Color**: #eb3434 (Red)
- **Secondary Color**: #f74b96 (Orange-Pink Gradient)
- **Typography**: Montserrat & Poppins from Google Fonts
- **Framework**: Bootstrap 5.3+ with custom styling
- **Animations**: AOS (Animate On Scroll) library
- **Icons**: Font Awesome 6.4.0

## 📁 Project Structure

```
project/
│
├── index.html               # Homepage
├── about.html               # About page
├── contact.html             # Contact page with form
├── thank-you.html           # Thank-you page after form submit
│
├── form-handler.php         # PHP script to handle form submissions
├── .htaccess                # Remove .html from URLs and security
│
├── assets/
│   ├── css/
│   │   └── style.css        # Main custom styles
│   │
│   ├── js/
│   │   └── script.js        # Custom JavaScript functionality
│   │
│   ├── images/              # All images
│   │   ├── hero/            # Hero section images
│   │   ├── team/            # Team photos
│   │   └── icons/           # Icons
│   │
│   ├── fonts/               # Custom fonts (if needed)
│   │
│   └── vendor/              # Third-party libraries
│       └── bootstrap/
│           ├── css/bootstrap.min.css
│           └── js/bootstrap.bundle.min.js
│
├── includes/                # Reusable parts
│   ├── header.html
│   └── footer.html
│
└── README.md                # This file
```

## 🚀 Features

### Homepage (index.html)

- Hero section with call-to-action buttons
- Class highlights (Bollywood, Zumba, Yoga, Kathak)
- About section with mission statement
- Trainer profiles with photos and expertise
- Program offerings (Group, Online, Personal, Corporate)
- Testimonials carousel
- News/Blog section
- Call-to-action section

### About Page (about.html)

- Company story and mission
- Values and philosophy
- Why choose Anchor section
- Community information
- Statistics and achievements

### Contact Page (contact.html)

- Contact information (address, phone, email)
- Contact form with validation
- Studio hours
- Interactive map
- Multiple contact methods

### Thank You Page (thank-you.html)

- Confirmation message
- Next steps information
- Additional resources
- Contact information

## 🛠️ Technical Features

### Frontend

- **Bootstrap 5.3+**: Responsive grid system and components
- **Custom CSS**: Brand-specific styling with CSS variables
- **JavaScript**: Interactive features and form validation
- **AOS Library**: Scroll animations
- **Font Awesome**: Professional icons
- **Google Fonts**: Montserrat & Poppins typography

### Backend

- **PHP Form Handler**: Processes contact form submissions
- **Email Integration**: Sends notifications and auto-replies
- **Form Validation**: Client-side and server-side validation
- **Security**: Input sanitization and CSRF protection

### Performance

- **Lazy Loading**: Images load as needed
- **Compression**: Gzip compression enabled
- **Caching**: Browser caching for static assets
- **Minification**: Optimized CSS and JavaScript

### SEO & Accessibility

- **Semantic HTML5**: Proper structure and landmarks
- **Meta Tags**: Open Graph and Twitter Card support
- **Alt Text**: All images have descriptive alt text
- **ARIA Labels**: Screen reader accessibility
- **Clean URLs**: .htaccess removes .html extensions

## 📱 Responsive Design

The website is fully responsive and optimized for:

- **Desktop**: 1200px+ (Full layout)
- **Tablet**: 768px - 1199px (Adjusted grid)
- **Mobile**: 320px - 767px (Stacked layout)

## 🔧 Setup Instructions

### For SiteGround Hosting:

1. **Upload Files**:

   - Upload all files to your public_html directory
   - Ensure PHP is enabled on your hosting

2. **Configure Email**:

   - Update the email address in `form-handler.php` (line 45)
   - Test the contact form to ensure emails are working

3. **SSL Certificate**:

   - Enable SSL in your SiteGround control panel
   - Uncomment the HTTPS redirect lines in `.htaccess` (lines 67-68)

4. **Domain Setup**:
   - Point your domain to the hosting directory
   - Update any hardcoded URLs in the files

### Local Development:

1. **XAMPP/WAMP**:

   - Place files in htdocs/www directory
   - Start Apache and MySQL services
   - Access via `http://localhost/project-name`

2. **Live Server** (VS Code):
   - Install Live Server extension
   - Right-click on index.html and select "Open with Live Server"

## 📧 Contact Form Configuration

The contact form (`contact.html`) sends data to `form-handler.php` which:

- Validates all input fields
- Sanitizes data to prevent XSS
- Sends email to admin
- Sends auto-reply to customer
- Logs submissions to `contact_submissions.log`

### Required Fields:

- First Name
- Last Name
- Email
- Subject
- Message

### Optional Fields:

- Phone Number
- Newsletter Subscription

## 🎨 Customization

### Colors:

Update CSS variables in `assets/css/style.css`:

```css
:root {
  --primary-color: #eb3434;
  --secondary-color: #f74b96;
  /* ... other variables */
}
```

### Content:

- Update text content in HTML files
- Replace placeholder images with actual photos
- Modify contact information in footer and contact page

### Styling:

- Customize Bootstrap components in `style.css`
- Add new CSS classes as needed
- Modify animations and transitions

## 🔒 Security Features

- **Input Validation**: Both client and server-side
- **XSS Protection**: HTML special characters escaped
- **CSRF Protection**: Form tokens (can be added)
- **File Upload Restrictions**: Only specific file types
- **Directory Browsing**: Disabled
- **Hotlinking Protection**: Images protected

## 📊 Performance Optimization

- **Image Optimization**: WebP format recommended
- **CSS/JS Minification**: Use build tools for production
- **CDN Integration**: Consider for global performance
- **Database**: Add if storing user data

## 🐛 Troubleshooting

### Common Issues:

1. **Contact Form Not Working**:

   - Check PHP configuration
   - Verify email settings
   - Check server error logs

2. **Images Not Loading**:

   - Verify image paths
   - Check file permissions
   - Ensure images are uploaded

3. **Styling Issues**:
   - Clear browser cache
   - Check CSS file paths
   - Verify Bootstrap CDN links

## 📞 Support

For technical support or customization requests:

- Email: info@anchordance.com
- Phone: (555) 123-4567

## 📄 License

This project is proprietary to Anchor Dance & Fitness. All rights reserved.

---

**Last Updated**: January 2025
**Version**: 1.0.0
**Framework**: Bootstrap 5.3.2
