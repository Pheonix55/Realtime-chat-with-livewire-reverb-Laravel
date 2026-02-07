# Realtime Chat Application

A **WhatsApp‑inspired realtime chat application** built with **Laravel 12**, **Livewire 3**, and **Laravel Reverb**. The project focuses on clean architecture, realtime user experience, and production‑ready patterns without relying on a full SPA framework.

---

## ✨ Features

### 💬 Realtime Messaging
- 1‑to‑1 private chats
- Instant message delivery using **Laravel Reverb (WebSockets)**
- Typing indicators
- Message timestamps
- Online / offline user presence

### 🧑‍🤝‍🧑 Contacts & Users
- User list with last message preview
- Search users to start new conversations
- Excludes already‑connected or pending users

### 🎨 WhatsApp‑Inspired UI
- Chat‑style layout (sidebar + conversation panel)
- Message bubbles (sender / receiver separation)
- Smooth UI updates powered by **Livewire 3**
- Responsive design for desktop and tablet

### 🔐 Security & Architecture
- Laravel authentication
- Private WebSocket channels per user
- Clean separation of concerns (UI, state, realtime events)

---

## 🛠 Tech Stack

- **Backend:** Laravel 12
- **Frontend:** Livewire 3, Blade, Alpine.js
- **Realtime:** Laravel Reverb (WebSockets)
- **Database:** MySQL
- **Styling:** Tailwind CSS

---

## 📂 Project Structure (Relevant Parts)

```
app/
 ├── Livewire/
 │   ├── Chat/
 │   │   ├── ChatList.php
 │   │   ├── ChatWindow.php
 │   │   └── MessageInput.php
 │
 ├── Events/
 │   └── MessageSent.php
 │
resources/
 ├── views/
 │   └── livewire/chat/
 │
routes/
 └── web.php
```

---

## 🚀 Installation & Setup

### 1️⃣ Clone the repository
```bash
git clone https://github.com/Pheonix55/Realtime-chat-with-livewire-reverb-Laravel.git
cd your-repo-name
```

### 2️⃣ Install dependencies
```bash
composer install
npm install
```

### 3️⃣ Environment setup
```bash
cp .env.example .env
php artisan key:generate
```

Configure your database and Reverb credentials in `.env`.

### 4️⃣ Run migrations
```bash
php artisan migrate
```

### 5️⃣ Build assets
```bash
npm run dev
```

### 6️⃣ Start Reverb
```bash
php artisan reverb:start
```

### 7️⃣ Serve the application
```bash
php artisan serve
```

---

## 📡 Realtime Implementation Notes

- **Laravel Reverb** is used for WebSocket communication
- Messages are broadcast using private user channels
- Livewire listens to broadcasted events and updates UI instantly
- No polling or SPA framework is used

---

## 🧪 Current Status

✔ Realtime chat fully implemented  
✔ UI inspired by WhatsApp chat layout  
✔ Clean commit and branch structure  

---

## 🗺 Roadmap

Planned next features:
- 🔊 Audio calling using WebRTC
- 📹 Video calling using WebRTC
- 📎 File & media sharing
- ✅ Message read receipts
- 📞 Call history

---

## 📌 Why This Project

This project demonstrates:
- Realtime system design with Laravel
- Livewire 3 reactive UI patterns
- WebSocket‑based communication using Reverb
- Scalable foundation for chat and calling features

It is built as a **portfolio‑grade project** with real‑world architecture in mind.

---

## 📄 License

This project is open‑source and available for learning and demonstration purposes.

