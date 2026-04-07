
import { initializeApp } from "https://www.gstatic.com/firebasejs/10.7.0/firebase-app.js";
import { getAuth } from "https://www.gstatic.com/firebasejs/10.7.0/firebase-auth.js";
import { getFirestore } from "https://www.gstatic.com/firebasejs/10.7.0/firebase-firestore.js";
import { getDatabase } from "https://www.gstatic.com/firebasejs/10.7.0/firebase-database.js";

const firebaseConfig = {
  apiKey: "AIzaSyCZW3ow06GQyVQ3GBAgWYV8dl6mhMsRarc",
  authDomain: "health-without-distance.firebaseapp.com",
  databaseURL: "https://health-without-distance-default-rtdb.firebaseio.com",
  projectId: "health-without-distance",
  storageBucket: "health-without-distance.firebasestorage.app",
  messagingSenderId: "1012149780932",
  appId: "1:1012149780932:web:834673b482214d45166491"
};

const app  = initializeApp(firebaseConfig);
const auth = getAuth(app);
const db   = getFirestore(app);
const rtdb = getDatabase(app);

export { auth, db, rtdb };