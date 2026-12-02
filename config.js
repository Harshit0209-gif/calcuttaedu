/* ============================================================
   EDIT THIS FILE to change contact details and form behaviour.
   Leave a value empty ("") to hide that item on the website.
   ============================================================ */
window.SITE_CONFIG = {
  orgName: "Calcutta Education Society",

  // Phone number with country code. Used for the "Call" button.
  phone: "+91 89616 88441",

  // WhatsApp number, digits only, with country code (e.g. 919876543210)
  whatsapp: "918961688441",

  // Email where enquiries should arrive
  email: "info@calcuttaedu.com",

  // Postal address (optional). Use \n for a new line.
  address: "",

  // "Taught by" names shown under each programme. Leave "" to hide.
  instructors: { french: "", cyber: "", math: "", physics: "" },

  // CONTACT FORM
  // Option 1 (default): leave formAction empty. The form opens the visitor's
  //   email app with the message pre-filled, addressed to the email above.
  // Option 2: paste a form-service URL (for example from Formspree) so
  //   messages are delivered straight to your inbox without opening an email app.
  formAction: "",

  // Option 3: EmailJS (delivers to your Gmail). Fill all three to enable it.
  emailjs: { publicKey: "Y1J5AOErDV1McSQuQ", serviceId: "service_13mpt0d", templateId: "template_7jh1tvt" },
  formSubject: "New enquiry from the website"
};
