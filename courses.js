/* ============================================================
   PROGRAMME CONTENT. Edit the text below to update the website.
   Each module is: [title, tagline, [bullet 1, bullet 2]]
   ============================================================ */
window.PROGRAMMES = [
{
  id:"comm", tab:"Communication & Career Skills",
  tag:"Speak • Write • Succeed", title:"Communication & Career Skills",
  head:"Build the skills that open doors.",
  lead:"Practical, personal training for every stage of your journey.",
  modules:[
    ["Spoken English","Speak fluently and confidently, every day.",["Pronunciation and vocabulary","Conversation and fluency practice"]],
    ["Interview Preparation","Walk into any interview prepared and poised.",["Introducing yourself with confidence","Answering common questions clearly"]],
    ["School & College Skills","Express ideas sharply in academic settings.",["Presentations and group discussions","Classroom and viva communication"]],
    ["Office & Workplace Skills","Communicate like a polished professional.",["Meetings, calls and conversations","Clear, courteous business language"]],
    ["Creative Writing","Turn ideas into vivid, well-crafted words.",["Stories, essays and expression","Building a distinctive voice"]],
    ["Soft Skills","The people skills that shape careers.",["Interpersonal skills","Confidence and public speaking"]]
  ],
  keys:["Confidence","Clarity","Creativity","Professionalism"],
  note:"Available as online classes"
},
{
  id:"french", tab:"French",
  tag:"Parler • Lire • Écrire", title:"French Language Programme",
  head:"Learn French the right way.",
  lead:"From first words to confident conversation, step by step.",
  modules:[
    ["Foundation French","Start from the very beginning.",["Alphabet, sounds and pronunciation","Greetings and everyday phrases"]],
    ["Grammar Essentials","Build a strong, clear base.",["Verbs, tenses and sentence structure","Gender, articles and agreement"]],
    ["Speaking & Listening","Understand and be understood.",["Guided conversation practice","Listening to everyday French audio"]],
    ["Reading & Writing","Express yourself on paper.",["Short passages and comprehension","Letters, emails and short essays"]],
    ["Exam Preparation","Practise with purpose.",["School-level and DELF-style practice","Revision, tests and feedback"]],
    ["French for Career & Travel","Use French beyond the classroom.",["Workplace and travel conversations","Introducing yourself in French"]]
  ],
  keys:["Pronunciation","Grammar","Conversation","Confidence"]
},
{
  id:"cyber", tab:"Cyber Security",
  tag:"Secure • Protect • Defend", title:"Cyber Security", kicker:"Industry-Led Programme",
  head:"Learn it from someone who works in it.",
  lead:"Understand the threats. Build the skills to stop them.",
  modules:[
    ["Cyber Security Basics","Know the landscape first.",["Common threats and attack types","How networks and the internet work"]],
    ["Safe Online Practices","Protect yourself every day.",["Passwords, phishing and scams","Digital privacy and safe browsing"]],
    ["Network & System Security","Defend devices and data.",["Firewalls, VPNs and encryption basics","Securing computers and phones"]],
    ["Ethical Hacking Basics","Think like an attacker, act as a defender.",["Vulnerabilities and testing concepts","Hands-on practice in safe labs"]],
    ["Real-World Case Studies","Learn from actual incidents.",["Famous breaches and what went wrong","Incident response basics"]],
    ["Careers in Cyber Security","See where this skill can take you.",["Roles, skills and certifications","Building your first portfolio"]]
  ],
  keys:["Awareness","Protection","Practice","Careers"],
  note:"Real-world experience from the field, not just textbooks."
},
{
  id:"math", tab:"Mathematics",
  tag:"Think • Solve • Excel", title:"Mathematics: Concepts & Practice",
  head:"Make maths clear, logical and enjoyable.",
  lead:"Strong concepts, steady practice and faster problem solving.",
  modules:[
    ["Numbers & Arithmetic","Get the foundations right.",["Number types, ratios and percentages","Mental maths and speed techniques"]],
    ["Algebra","Master equations and expressions.",["Linear and quadratic equations","Polynomials and identities"]],
    ["Geometry & Mensuration","See maths in shapes.",["Triangles, circles and theorems","Area, volume and surface area"]],
    ["Trigonometry","Angles made simple.",["Ratios, identities and applications","Heights and distances"]],
    ["Statistics & Probability","Make sense of data.",["Mean, median, mode and graphs","Chance, events and probability"]],
    ["Exam Preparation","Practise with purpose.",["Board and competitive-exam practice","Timed tests and doubt clearing"]]
  ],
  keys:["Concepts","Practice","Speed","Accuracy"],
  note:"Clear explanations and plenty of guided problem solving."
},
{
  id:"physics", tab:"Physics",
  tag:"Observe • Understand • Apply", title:"Physics: Concepts & Numericals",
  head:"Understand the laws that run the world.",
  lead:"Learn the ideas first, then solve with confidence.",
  modules:[
    ["Mechanics","Motion, force and energy.",["Laws of motion and gravitation","Work, energy and momentum"]],
    ["Heat & Thermodynamics","Understand energy in action.",["Temperature, heat and gas laws","Laws of thermodynamics"]],
    ["Light & Optics","How we see the world.",["Reflection, refraction and lenses","Optical instruments"]],
    ["Electricity & Magnetism","Power the modern world.",["Circuits, current and resistance","Magnetic effects and induction"]],
    ["Waves & Sound","Vibrations and oscillations.",["Wave motion and sound","Oscillations and resonance"]],
    ["Modern Physics","Step into the 20th century.",["Atoms, nuclei and radioactivity","Introduction to quantum ideas"]]
  ],
  keys:["Concepts","Numericals","Experiments","Exam Ready"],
  note:"Concept-first teaching with practical, exam-ready problem solving."
}];

/* ============================================================
   SUBJECT TILES. Edit names, descriptions and colours here.
   key = style class, g = big background glyph, a = accent, t = tint,
   link = id of a programme above (opens that tab), or "" to go to Contact.
   ============================================================ */
window.SUBJECTS = [
  {key:"eng",   name:"English Language & Literature", cat:"Languages",       g:"Aa",  desc:"Language and literature.", a:"#6D4AE8", t:"#F1EDFF", link:""},
  {key:"fr",    name:"French",                        cat:"Languages",       g:"é",   desc:"From first words to confident conversation.", a:"#3D5AFE", t:"#EDF0FF", link:"french"},
  {key:"cyber", name:"Cyber Security",                cat:"Technology",      g:"</>", desc:"Understand the threats. Build the skills to stop them.", a:"#2BE3A4", t:"#0B1233", link:"cyber"},
  {key:"math",  name:"Mathematics",                   cat:"Sciences",        g:"∑",   desc:"Concepts, practice and faster problem solving.", a:"#E08A00", t:"#FFF6E3", link:"math"},
  {key:"phy",   name:"Physics",                       cat:"Sciences",        g:"λ",   desc:"Concepts and numericals.", a:"#0891B2", t:"#E6F8FC", link:"physics"},
  {key:"bio",   name:"Biology",                       cat:"Sciences",        g:"Bio", desc:"Life science, from cells to ecosystems.", a:"#65A30D", t:"#F1F9E4", link:""},
  {key:"sst",   name:"Social Science (SST)",          cat:"Social Science",  g:"SST", desc:"Social Science.", a:"#16A34A", t:"#E9F9EE", link:""},
  {key:"eco",   name:"Economics",                     cat:"Social Science",  g:"₹",   desc:"Markets, money and how economies work.", a:"#0F766E", t:"#E6F7F3", link:""},
  {key:"hi",    name:"Hindi",                         cat:"Languages",       g:"अ",   desc:"हिन्दी भाषा और साहित्य", a:"#EA580C", t:"#FFF0E6", link:""},
  {key:"bn",    name:"Bengali",                       cat:"Languages",       g:"অ",   desc:"বাংলা ভাষা ও সাহিত্য", a:"#D6246E", t:"#FFEAF3", link:""}
];
