Salamat Health Platform 🏥💊

Salamat (meaning "Wellness") is a comprehensive Digital Health Management System built with the Laravel framework. The platform is designed to bridge the gap between healthcare providers and patients, offering a secure environment for managing medical records, appointment scheduling, and health resource accessibility.

✨ Key Features

Patient Management: Secure digital profiles for patients to store medical history, prescriptions, and personal health data.

Appointment Scheduling: An intuitive booking system for medical consultations with real-time availability updates.

Doctor/Clinic Directory: Advanced search and filtering to help patients find specialized healthcare providers based on expertise and location.

E-Prescriptions: Tools for healthcare professionals to generate and manage digital prescriptions securely.

Medical Records Privacy: High-level encryption and access control to ensure the confidentiality of sensitive medical information.

Admin Insights: A robust dashboard for monitoring platform activity, service quality, and healthcare analytics.

🛠 Technical Stack

Backend: Laravel 10.x

Database: MySQL

Frontend: Blade Templates, JavaScript, Tailwind CSS / Bootstrap.

Architecture: Standard MVC pattern for modularity and ease of maintenance.

Security: Built-in protection against SQL injection and CSRF, with secure data hashing for user credentials.

🚀 Installation & Setup

To deploy Salamat locally:

Clone the Repository:

git clone [https://github.com/JoudyKh/Salamat.git](https://github.com/JoudyKh/Salamat.git)
cd Salamat


Install Dependencies:

composer install
npm install && npm run dev


Environment Configuration:

Copy .env.example to .env.

Update your local database settings.

php artisan key:generate


Database Migration:

php artisan migrate --seed


Start the Server:

php artisan serve


📂 Engineering Highlights

Data Sensitivity: Implementation of strict authorization policies to ensure only authorized medical personnel can access patient files.

Relational Complexity: Efficient management of many-to-many relationships (e.g., Doctors, Specializations, and Appointments).

Scalability: Designed with a service-oriented mindset to allow for future integration with laboratory or pharmacy systems.

👩‍💻 Developer

Joudy Alkhatib

GitHub: @JoudyKh

LinkedIn: Joudy Alkhatib

Email: joudyalkhatib38@gmail.com

Salamat - Empowering Health Through Innovation.
