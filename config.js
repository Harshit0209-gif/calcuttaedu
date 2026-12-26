/* ============================================================
   EDIT THIS FILE to change contact details and form behaviour.
   Leave a value empty ("") to hide that item on the website.
   ============================================================ */
window.SITE_CONFIG = {
  orgName: "Calcutta Education Society",

  // Phone number with country code. Used for the "Call" button.
  phone: "+91 89616 88441",

  // WhatsApp number, digits only, with country code (e.g. 919876543210)
  whatsapp: "",

  // Email where enquiries should arrive
  email: "info@calcuttaedu.com",

  // Postal address (optional). Use \n for a new line.
  address: "",

  // "Taught by" names shown under each programme. Leave "" to hide.
  instructors: { french: "", cyber: "", math: "", physics: "" },

  // CONTACT FORM AND BOOK NOW FORM
  // Messages are sent straight to the email above, without opening the visitor's
  // email app, using the free FormSubmit service (no signup needed).
  // The first time a form is submitted on the live site, FormSubmit emails an
  // activation link to the address above. Click it once and bookings will start arriving.
  // To use another service (for example Formspree), replace this URL with theirs.
  // Leave "" to fall back to the same FormSubmit link built from the email above.
  formAction: "https://formsubmit.co/ajax/info@calcuttaedu.com",
  formSubject: "New enquiry from the website",

  // Folder that holds the teacher login files on the server (leave as is unless you move it).
  teacherPortal: "/teacher/",

  // SOCIAL MEDIA LINKS (shown in the side rail and the footer). Leave "" to keep an icon inactive.
  social: {
    facebook: "https://www.facebook.com/profile.php?id=61597978430575",
    youtube: "",
    x: "",
    linkedin: ""
  }
};
