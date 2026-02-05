// firebase.js  (FOR HTML PROJECTS)

import { initializeApp } from "https://www.gstatic.com/firebasejs/10.7.1/firebase-app.js";
import { getAuth } from "https://www.gstatic.com/firebasejs/10.7.1/firebase-auth.js";
import { getFirestore } from "https://www.gstatic.com/firebasejs/10.7.1/firebase-firestore.js";
import { getStorage } from "https://www.gstatic.com/firebasejs/10.7.1/firebase-storage.js";

const firebaseConfig = {
  apiKey: "AIzaSyAp1_UejeuGHkuQYmEESI8MAk2olZAljM4",
  authDomain: "loanapp-faeee.firebaseapp.com",
  projectId: "loanapp-faeee",
  storageBucket: "loanapp-faeee.appspot.com",
  messagingSenderId: "802079676105",
  appId: "1:802079676105:web:357fb58bbba2f431f05f18"
};

// Initialize Firebase
const app = initializeApp(firebaseConfig);

// Export Firebase services
export const auth = getAuth(app);
export const db = getFirestore(app);
export const storage = getStorage(app);

console.log("Firebase initialized successfully");
