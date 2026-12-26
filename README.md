<p align="center">
  <a href="https://languagecourses.dawidolko.pl/"><img src="docs/readme/share-banner.jpg" alt="Language Courses: the home page with a finder for courses beside a photograph of a street in Kyoto, above a band with the name and languagecourses.dawidolko.pl" width="100%"></a>
</p>

<p align="center">
  <a href="https://youtu.be/Rjnw00AN1Xw"><img src="docs/readme/banner.webp" alt="Language Courses: the flags of the languages in the course catalogue" width="100%"></a>
</p>

# LanguageCourses-Project-Laravel

> 🚀 **Modern Language Learning Platform** - A course enrollment system on Laravel with a cart, chosen start dates, and responsive design

![Laravel](https://img.shields.io/badge/Laravel-12-FF2D20?logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.2-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8-4479A1?logo=mysql&logoColor=white)
![Blade](https://img.shields.io/badge/Blade-templates-F05340?logo=laravel&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-compose-2496ED?logo=docker&logoColor=white)
![License](https://img.shields.io/badge/License-MIT-green)

**Live demo:** [languagecourses.dawidolko.pl](https://languagecourses.dawidolko.pl) · **Video of version 1:** [youtu.be/Rjnw00AN1Xw](https://youtu.be/Rjnw00AN1Xw)

## 📋 Description

Welcome to the **Language Course Enrollment Platform** repository! This Laravel-based web application simplifies the process of browsing, filtering, and enrolling in language courses. The platform provides users with a seamless experience featuring modern authentication, a cart that turns into enrollments, and comprehensive course management capabilities. The interface of the application is in Polish.

This project demonstrates best practices in Laravel development, including Eloquent ORM, Blade templating, middleware, and server-side validation. Whether students are looking to improve language skills or explore new ones, this platform ensures a hassle-free and engaging learning journey.

## 🐳 Quick Start with Docker (Recommended)

The easiest way to run this project is using Docker. Everything is automated!

### Prerequisites

- Docker Desktop or Docker Engine
- Docker Compose

The public demo, one small container with SQLite that is reset every night, is described in [deploy](deploy/README.md).

### One-Command Setup

```bash
cd .tools/docker
docker compose up -d --build
```

That's it! 🎉 The setup automatically:

- ✅ Installs all PHP dependencies (Composer)
- ✅ Installs all Node.js dependencies (NPM)
- ✅ Builds frontend assets
- ✅ Generates application key
- ✅ Runs database migrations
- ✅ Seeds database with test data (on the first start only)
- ✅ Generates course images
- ✅ Sets appropriate permissions

### Access Points

After starting Docker containers:

- **Application**: http://localhost:8001
- **phpMyAdmin**: http://localhost:8081
    - Server: `db`
    - Username and password: see `.tools/docker/docker-compose.yml`
- **MySQL** from the host: port 3308

### Docker Management Commands

```bash
# Stop containers
docker compose down

# View logs
docker compose logs -f app

# Restart containers
docker compose restart

# Rebuild from scratch
docker compose down -v
docker compose up -d --build
```

For more Docker commands and troubleshooting, see [Docker Documentation](.tools/docker/README.md).

---

## 🖼️ Screenshots

![Home page: the finder for courses beside a photograph of Kyoto with a sentence in Japanese and its translation](docs/screenshots/home.webp)

| | |
| --- | --- |
| ![Course list with filters for language, level, price and length](docs/screenshots/courses.webp) | ![Course page: photograph, price, days and dates to start](docs/screenshots/course.webp) |
| ![Result of the placement quiz: the level, the score per level and suggested courses](docs/screenshots/placement-result.webp) | ![Student panel: enrolments with progress beside the next lessons](docs/screenshots/student-panel.webp) |
| ![Course page in the dark theme](docs/screenshots/course-dark.webp) | ![Home page, course page and student panel on a phone](docs/screenshots/phone.webp) |

## 📁 Repository Structure

```
LanguageCourses-Project-Laravel/
├── 📁 app/
│   ├── 🎮 Http/
│   │   ├── Controllers/
│   │   │   ├── HomeController.php      # Landing page and terms
│   │   │   ├── CoursesController.php   # Catalogue and course page
│   │   │   ├── PlacementController.php # Placement quiz, stateless
│   │   │   ├── PagesController.php     # Levels, teachers, phrases, photo credits
│   │   │   ├── CartController.php      # Cart and checkout, which creates enrollments
│   │   │   ├── EnrollmentController.php # Lesson plan, confirmation, calendar file, cancelling
│   │   │   ├── UsersController.php     # Profile, avatar, password
│   │   │   ├── AdminController.php     # Courses, lessons, teachers, users, enrollments
│   │   │   ├── AuthController.php      # Registration and sign-in
│   │   │   └── SitemapController.php   # sitemap.xml and robots.txt
│   │   └── Middleware/                 # IsAdmin, DemoMode, SecurityHeaders
│   ├── 📦 Models/                      # Eloquent ORM models
│   ├── Policies/, Providers/           # Authorization and service providers
│   └── 🔧 Support/                     # Timetable, placement levels, filters, photos, SEO, Polish plurals
├── 📁 database/
│   ├── data/catalogue.php              # The sample school: teachers, courses, lessons, phrases
│   ├── 🌱 seeders/                     # Database seeders
│   ├── 🔄 migrations/                  # Database migrations
│   └── 🏭 factories/                   # Model factories
├── 📁 resources/
│   ├── 📄 views/                       # Blade templates: courses, placement, pages, user, admin, auth, errors, layouts
│   ├── data/placement.php              # Questions of the placement quiz
│   ├── 🎨 css/                         # Stylesheets
│   └── 💻 js/                          # JavaScript assets
├── 📁 routes/
│   ├── 🌐 web.php                      # Web routes
│   └── ⚙️ console.php                  # Console commands
├── 📁 image/                           # Course images, avatars, logo
├── 📁 public/                          # Public assets and entry point
├── 📁 config/                          # Application configuration, photos.php with authors and licences
├── 📁 docs/                            # Pictures of this README
├── 📁 .tools/docker/                   # Dockerfile, compose file, nginx, entrypoint
├── ⚙️ .env.example                     # Environment configuration template
├── 📦 composer.json                    # PHP dependencies
├── 📦 package.json                     # Node.js dependencies
└── 📖 README.md                        # Project documentation
```

## 🧩 The Model

```
User ──< Enrollment >──< Lesson >── Course >── Teacher
              (enrollment_lesson)
```

An enrollment is the center of the application. It belongs to a user, points at a course through its lessons, carries the date the student picked and moves through a status (`pending`, `approved`, `completed`). A course has a level, the days and the hour of its lessons, what the student can do after it and a few phrases. The number of lessons, the hours, the dates and the progress are counted from the lessons and the start date, never stored, so they always agree. `Role` is a table of its own, so a user can be promoted without a migration.

## 🚀 Getting Started

### Option 1: Docker (Recommended) 🐳

See the [Quick Start with Docker](#-quick-start-with-docker-recommended) section above.

### Option 2: Manual Installation

#### 1. Clone the Repository

```bash
git clone https://github.com/dawidolko/LanguageCourses-Project-Laravel.git
cd LanguageCourses-Project-Laravel
```

#### 2. Install Dependencies

```bash
# Install PHP dependencies
composer install

# Install Node.js dependencies
npm install
```

#### 3. Environment Configuration

```bash
# Create environment file
cp .env.example .env

# Generate application key
php artisan key:generate

# Configure your database in .env file

# Link the storage directory (course images and avatars)
php artisan storage:link
```

#### 4. Database Setup

```bash
# Run database migrations
php artisan migrate

# (Optional) Seed database with sample data
php artisan db:seed
```

The sample accounts, an administrator among them, are in `database/seeders/UsersSeeder.php`.

#### 5. Compile Assets

```bash
# Compile frontend assets
npm run dev

# Or for production
npm run build
```

#### 6. Start Development Server

```bash
# Start Laravel development server
php artisan serve
```

- Access the application at [http://localhost:8000](http://localhost:8000)

## ⚙️ System Requirements

### **Essential Tools:**

- **PHP** (version 8.2 or higher)
- **Composer** for PHP dependency management
- **MySQL** or **MariaDB** (10.6 or higher)
- **Node.js** (20.19 or higher, required by Vite 7) and **NPM** for asset compilation
- **Git** for version control

### **Development Environment:**

- **Laravel** (version 12.x)
- **Code Editor** (VS Code, PhpStorm, Sublime Text)
- **Web Server** (Apache, Nginx, or Laravel built-in server)
- **Database Management Tool** (phpMyAdmin, MySQL Workbench)

### **Payment Gateway:**

- None needed: checkout saves the enrollment and takes no payment. The **Stripe** PHP library is installed and is the place to add payments later

### **Recommended Extensions:**

- **Laravel** syntax highlighting and IntelliSense
- **Blade** template support
- **PHP Intelephense** for code completion
- **Prettier** for code formatting
- **ESLint** for JavaScript code quality

### **Laravel Ecosystem:**

- **Eloquent ORM** for database operations
- **Blade Templating Engine** for views
- **Vite** for asset compilation
- **Session guard** of Laravel for authentication

## ✨ Key Features

### **👤 User Management**

- Secure registration and authentication system
- Personal user dashboard with profile management
- Student panel with the next lessons, the enrolled courses, their progress and statuses
- Lesson plan of every enrollment with a calendar file (`.ics`) and a printable confirmation marked as a sample
- An enrollment that waits for approval can be withdrawn
- Change of name, password and avatar in the settings
- One avatar everywhere: the person's picture, or initials on a colour that comes from the name
- A new password signs the other browsers out; sign-out is a POST with a CSRF token

### **📚 Course Catalog**

- 27 sample courses in 15 languages, each with its own photograph, level (A1 to C1) and a programme of 6 to 10 lessons
- Course page with the programme, the skills after the course, phrases with a translation and, where the script needs it, a reading, a placement hint, the teacher and related courses
- Search by name and filters by language, level, price and length, kept in the address, with sorting and pagination
- Upcoming start dates that follow the days of the course and skip Polish holidays

### **🧭 Placement and Reading**

- Placement quiz for English, German and Spanish: 12 questions, a suggested level with courses and an explanation of every answer; nothing is stored
- Description of the levels, a page of the teachers and a phrase book of all courses
- Photo credits with the author, licence and source of every photograph
- `sitemap.xml` and `robots.txt` generated from the current catalogue

### **🛒 Cart and Checkout**

- Several courses in one cart, kept in the session; a chosen date is saved at once
- Checkout in one database transaction: either every course is saved or none
- Automated enrollment confirmation on the profile page
- No online payment yet; Stripe and PayPal remain an idea for further development

### **🎓 Enrollment System**

- Flexible course enrollment options
- Start date chosen by the student, from today up to six months ahead, checked on the server
- Availability of the course checked again at checkout
- One enrollment per course, linked to all its lessons

### **⚙️ Administrative Panel**

- Complete course management (CRUD operations)
- Management of users, and of lessons and teachers
- Overview of enrollments by status, with the ones that wait for a decision first
- Lesson days, hour, skills and phrases of a course edited in one form
- Course pictures and avatars in JPG, PNG or WEBP up to 2 MB, under random names
- Access guarded by the `IsAdmin` middleware; administrators cannot delete or demote their own account

### **📱 Responsive Design**

- Fully optimized for desktop, tablet, and mobile devices
- Light and dark theme: the one of the system at first, then the one chosen with the switch in the header
- Modern Bootstrap 5 UI components
- Intuitive navigation and user experience
- Tables turn into blocks on phones and tablets
- Labels, hints and error summaries prepared for assistive technologies

## 🛠️ Technologies Used

- **Laravel 12.x** - Robust PHP framework with elegant syntax
- **MySQL/MariaDB** - Reliable relational database management
- **Docker Compose** - PHP-FPM with nginx, MySQL, Redis and phpMyAdmin
- **Bootstrap 5** - Modern responsive frontend framework
- **Blade** - Laravel's powerful templating engine
- **Eloquent ORM** - Intuitive database interaction
- **Composer** - PHP dependency management
- **Vite** - Asset compilation
- **NPM** - Node.js package management

## 🌍 Live Demo

The application runs at [languagecourses.dawidolko.pl](https://languagecourses.dawidolko.pl): one button signs in as a sample student, and the data is reset every night.

The video on YouTube shows version 1, before the new look:

[![Video of the application: the home page with the course tiles, click to watch on YouTube](image/youtube.png)](https://youtu.be/Rjnw00AN1Xw)

## 📚 Learning Resources

### **Laravel Documentation:**

- Official [Laravel Documentation](https://laravel.com/docs)
- [Laracasts](https://laracasts.com) - Video tutorials and courses

### **Additional Resources:**

- [Laravel News](https://laravel-news.com) - Latest updates and articles
- [Laravel Daily](https://laraveldaily.com) - Tips and tricks

## 🤝 Contributing

Contributions are highly welcomed! Here's how you can help:

- 🐛 **Report bugs** - Found an issue? Let us know!
- 💡 **Suggest improvements** - Have ideas for better features?
- 🔧 **Submit pull requests** - Share your enhancements and solutions
- 📖 **Improve documentation** - Help make the project clearer

Feel free to open issues or reach out through GitHub for any questions or suggestions.

## 👨‍💻 Author

Created by **Dawid Olko** - Part of the Laravel web development series.

## ♿ Accessibility

An accessibility panel in the corner of every page changes text size, contrast, font and motion, and remembers the choice on the device. It sits on top of the markup and does not replace accessible markup.

## ❤️ Support

Like the project? You can support it with [GitHub Sponsors](https://github.com/sponsors/dawidolko) or [Buy Coffee](https://buycoffee.to/dawidolko).

## 📄 License

This project is open source and available under the [MIT License](LICENSE). Images keep their own terms, listed in [CREDITS.md](CREDITS.md).
