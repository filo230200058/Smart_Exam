// server.js - Simplified version for better compatibility
const express = require("express");
const fs = require("fs");
const path = require("path");

// Create Express app
const app = express();
const PORT = 3000;

// Middleware
app.use(express.json({ limit: "5mb" }));
app.use(express.urlencoded({ extended: true }));

// CORS middleware
app.use((req, res, next) => {
  res.setHeader("Access-Control-Allow-Origin", "*");
  res.setHeader("Access-Control-Allow-Methods", "GET, POST, PUT, DELETE, OPTIONS");
  res.setHeader("Access-Control-Allow-Headers", "Content-Type, Authorization");
  if (req.method === "OPTIONS") {
    return res.sendStatus(200);
  }
  next();
});

// Serve static files
app.use(express.static(path.join(__dirname)));

// File paths
const CMDS_PATH = path.join(__dirname, "commands.jsonl");
const LOGS_PATH = path.join(__dirname, "logs.jsonl");

// Ensure log files exist
function ensureLogFile(filePath) {
  if (!fs.existsSync(filePath)) {
    fs.writeFileSync(filePath, "");
  }
}

// Ensure log files exist
ensureLogFile(CMDS_PATH);
ensureLogFile(LOGS_PATH);

// Add an unlock command (called by dashboard)
app.post("/api/unlock", (req, res) => {
  try {
    const { sessionId, reason } = req.body || {};
    if (!sessionId) {
      return res.status(400).json({ error: "sessionId required" });
    }

    const cmd = { 
      action: "unlock", 
      sessionId, 
      reason: reason || "", 
      ts: new Date().toISOString() 
    };
    
    fs.appendFileSync(CMDS_PATH, JSON.stringify(cmd) + "\n");
    console.log("COMMAND ADDED:", cmd);
    return res.json({ ok: true });
  } catch (err) {
    console.error("Failed to write command", err);
    return res.status(500).json({ error: "write_failed" });
  }
});

// Background polling: return all pending commands and clear file
app.get("/commands", (req, res) => {
  try {
    if (!fs.existsSync(CMDS_PATH)) {
      return res.json({ commands: [] });
    }
    
    const txt = fs.readFileSync(CMDS_PATH, "utf8").trim();
    if (!txt) {
      return res.json({ commands: [] });
    }
    
    const lines = txt.split("\n").map(l => {
      try { 
        return JSON.parse(l); 
      } catch (e) { 
        console.error("Failed to parse command line:", l, e);
        return null; 
      }
    }).filter(Boolean);
    
    // Clear file after read
    fs.writeFileSync(CMDS_PATH, "");
    console.log("COMMANDS DELIVERED:", lines.length);
    return res.json({ commands: lines });
  } catch (err) {
    console.error("Failed to read/clear commands", err);
    return res.status(500).json({ error: "read_failed" });
  }
});

// Log endpoint
app.post("/api/log", (req, res) => {
  try {
    let logs = [];
    if (Array.isArray(req.body?.logs)) {
      logs = req.body.logs;
    } else if (Array.isArray(req.body)) {
      logs = req.body;
    } else if (req.body) {
      logs = [req.body];
    }

    logs.forEach(log => {
      try { 
        fs.appendFileSync(LOGS_PATH, JSON.stringify(log) + "\n"); 
        console.log("SERVER RECEIVED:", log);
      } catch (err) { 
        console.error("Failed to write log", err); 
      }
    });
    
    res.sendStatus(200);
  } catch (err) {
    console.error("Error processing logs", err);
    res.status(500).send("Error processing logs");
  }
});

// Get logs endpoint
app.get("/logs", (req, res) => {
  try {
    if (!fs.existsSync(LOGS_PATH)) {
      return res.type("text").send("");
    }
    
    const txt = fs.readFileSync(LOGS_PATH, "utf8");
    res.set("Cache-Control", "no-store");
    res.type("text").send(txt);
  } catch (err) {
    console.error("Error reading logs", err);
    res.status(500).send("Error reading logs");
  }
});

// Health check endpoint
app.get("/health", (req, res) => {
  res.json({ status: "OK", timestamp: new Date().toISOString() });
});

// Start server
const server = app.listen(PORT, "0.0.0.0", () => {
  console.log(`ProctorLite Server running on http://0.0.0.0:${PORT}`);
  console.log(`Process PID: ${process.pid}`);
});

// Handle graceful shutdown
process.on('SIGINT', () => {
  console.log('\nShutting down gracefully...');
  server.close(() => {
    console.log('Server closed.');
    process.exit(0);
  });
});

process.on('SIGTERM', () => {
  console.log('\nShutting down gracefully...');
  server.close(() => {
    console.log('Server closed.');
    process.exit(0);
  });
});

// Handle uncaught exceptions
process.on('uncaughtException', (err) => {
  console.error('Uncaught Exception:', err);
  process.exit(1);
});

process.on('unhandledRejection', (reason, promise) => {
  console.error('Unhandled Rejection at:', promise, 'reason:', reason);
  process.exit(1);
});