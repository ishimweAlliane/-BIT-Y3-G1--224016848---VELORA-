# VELORA – Where Music Becomes an Experience

## 1. Project Overview

VELORA is a web-based music streaming catalog designed to provide users with an enjoyable platform for discovering and exploring music.

Listeners can browse songs, discover artists, play music, create playlists and save their favourite songs. Artists can manage their music by uploading and managing their songs through dedicated accounts.

The application includes role-based access for listeners, artists and administrators.

This project was developed as part of the Bachelor of Business Information Technology (BIT) Year 3 coursework.

## 2. Main Features

### User Features
- User registration and login.
- Role-based authentication and access control.
- Secure password hashing and verification.
- Session-based authentication.

### Listener Features
- Browse available songs.
- Search songs by title or artist.
- View individual song details.
- Play and control music.
- Add and remove favourite songs.
- Create and manage playlists.

### Artist Features
- Upload music.
- View uploaded songs.
- Manage uploaded songs.
- Delete songs.

### Administrator Features
- Access the administrator dashboard.
- Manage platform users.

## 3. Technologies Used

The application was developed using:

- **HTML5** – Page structure.
- **CSS3** – Styling and responsive design.
- **JavaScript (Vanilla JavaScript)** – DOM manipulation, events and client-side validation.
- **PHP** – Server-side processing and application logic.
- **MySQL** – Database management.
- **PDO** – Secure database connectivity and prepared statements.
- **Fetch API** – Asynchronous communication with the server.
- **JSON** – Data exchange through the API.
- **XAMPP** – Local development environment.

## 4. Project Requirements and Implementation

VELORA demonstrates the following web development concepts:

- Relational database design using primary keys and foreign keys.
- Database normalization.
- PHP sessions and role-based access control.
- MVC architecture using models and controllers.
- PDO prepared statements.
- JavaScript DOM manipulation and event handling.
- Asynchronous requests using Fetch API.
- JSON API integration.
- Client-side and server-side form validation.
- CSRF protection.
- Password hashing using `password_hash()` and verification using `password_verify()`.
- Output escaping using `htmlspecialchars()`.
- Responsive web design.

## 5. Installation and Setup

Follow these steps to run VELORA locally.

### Prerequisites

- XAMPP
- A modern web browser
- A code editor (such as Visual Studio Code)

### Installation Steps

1. Install and open XAMPP.
2. Start Apache and MySQL.
3. Copy the `Music_streaming` project folder into the XAMPP `htdocs` directory.
4. Open phpMyAdmin in your browser:

   `http://localhost/phpmyadmin/`

5. Create a database named:

   `music_streaming`

6. For a fresh database installation, import the SQL files in this order:

   - `database/schema.sql` – Creates the database tables and relationships.
   - `database/seed.sql` – Inserts sample data for testing.

   **Important:** Import these files only when setting up a fresh database. Do not import them again into an existing database containing project data, as this may cause duplicate records or conflicts.

7. Open `config/database.php` and verify the database connection settings.

8. Open VELORA in your browser:

   `http://localhost/music_streaming/`

## 6. Database Configuration

The application uses a MySQL database named:

`music_streaming`

Database connection settings are located in:

`config/database.php`

The connection uses PHP Data Objects (PDO).

Default local XAMPP configuration may use:

- Host: `localhost`
- Database: `music_streaming`
- Username: `root`
- Password: Empty (depending on local XAMPP configuration)

Update these settings if your local MySQL configuration is different.

## 7. Database Structure

The database contains six tables:

| Table | Description |
|---|---|
| `users` | Stores user accounts, login information and roles. |
| `artists` | Stores artist profile information. |
| `songs` | Stores song details and file information. |
| `playlists` | Stores playlists created by users. |
| `playlist_songs` | Connects songs to playlists. |
| `favorites` | Stores users' favourite songs. |

The database uses primary keys, foreign keys and relational constraints to maintain data integrity.

## 8. Main Application Routes

The following are the main application pages and endpoints:

| File / Route | Description |
|---|---|
| index.php | Main homepage. |
| register.php | User registration. |
| login.php | User login. |
| logout.php | Logs out the current user. |
| songs.php | Browse and search songs. |
| song.php | View individual song details. |
| api/songs.php | JSON API endpoint for retrieving song information. |
| user/ | Listener dashboard and related pages. |
| artist/ | Artist dashboard and music management pages. |
| admin/ | Administrator dashboard and management pages. |

## 9. Project Structure

The main project directories include:

```text
Music_streaming/
│
├─ admin/
├── artist/
├── user/
├── api/
├── assets/
│   ├── css/
│   ├── js/
│   └── images/
├── config/
├── controllers/
├── database/
│   ├── schema.sql
│   └── seed.sql
├── models/
├── uploads/
├── index.php
├── register.php
├── login.php
├── logout.php
├── songs.php
├── song.php
├── README.md
└── TEST_PLAN.md
```

*Note: This is a simplified representation of the main project structure.*

## 10. Testing

The application was tested to verify its functionality, security and responsiveness.

Testing covered:

- User registration and login.
- Duplicate email prevention.
- Password validation.
- Role-based access control.
- Song uploading and deletion.
- Invalid file upload prevention.
- Song searching.
- Song details display.
- Adding and removing favourites.
- Duplicate favourite prevention.
- JSON API responses.
- CSRF protection.
- Responsive design.

A separate `TEST_PLAN.md` file contains 16 test cases, including expected results, actual results and test statuses.

## 11. Security Features

VELORA implements several security measures:

- Password hashing using `password_hash()`.
- Password verification using `password_verify()`.
- PDO prepared statements to help prevent SQL injection.
- CSRF tokens to protect form submissions.
- Server-side input validation.
- Output escaping using `htmlspecialchars()`.
- Session-based authentication.
- Role-based access restrictions.

## 12. Project Information

| Item | Details |
|---|---|
| Project Name | VELORA |
| Project Type | Online Music Streaming Catalog |
| Course | Web Programming |
| Programme | Bachelor of Business Information Technology |
| Academic Year | Year 3 |
| Reg No | 224026848|
| Database | MySQL |
| Development Environment | XAMPP |
| Backend | PHP |
| Frontend | HTML5, CSS3 and Vanilla JavaScript |



VELORA – Where Music Becomes an Experience.

## Project Demonstration Video

Watch the VELORA project demonstration video:

[Watch VELORA Demonstration](https://drive.google.com/file/d/16goTiPeCWah6K04MHM6IGJywQmURA5J6/view?usp=sharing)