# 🚀 Smart Habit Tracker API (Laravel)

A RESTful API built using Laravel to track daily habits, monitor progress, and calculate streaks.

---

## 📌 Features

- Create, update, delete habits
- Track daily habit completion
- Calculate current and longest streak
- View habit logs
- REST API architecture

---

## 🛠️ Tech Stack

- Laravel (PHP Framework)
- MySQL / SQLite
- REST API
- MVC Architecture

---

## 📸 API Screenshots

### 🔹 Get Habit Logs
![Logs](screenshots/logs.png.png)

### 🔹 Get Habit Streak
![Streak](screenshots/streak.png.png)

### 🔹 Today's Log Status
![Today](screenshots/today.png.png)

---

## 🚀 How to Run

1. Clone the repository  
2. Run: `composer install`  
3. Copy `.env.example` to `.env`  
4. Run: `php artisan key:generate`  
5. Run: `php artisan migrate`  
6. Run: `php artisan serve`  

---

## 📬 API Endpoints

- GET `/api/habits/{id}/logs`
- GET `/api/habits/{id}/streak`
- GET `/api/habits/{id}/logs/today`
- POST `/api/habits/{id}/log`

---

## 👩‍💻 Author

Aarzoo  
GitHub: https://github.com/AARZOO00
