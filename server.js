import express from "express";
import cors from "cors";

// Create a new express application instance
const app = express();

// App configuration
app.use(express.urlencoded({ extended: false }));

app.use(express.json());
app.use(cors());

// Routes PING
app.get("/ping", (req, res) => {
    res.send("pong");
});

app.listen(8000, () => {
    console.log("The server is now running on Port 8000");
});

// GET to chat, GET to generate