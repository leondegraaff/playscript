// De klussen van de avond, gedeeld door het scherm en de print.
const ALL = 'Iedereen', REST = 'Wie er nog is';
const jobs = [
  ['Eigen spullen uit de kleedkamer', [ALL], 'Mee naar huis', 'Laat niets staan'],
  ['Podiumdelen', [ALL], 'Berging, achterin', 'Netjes opstapelen'],
  ['Decorpanelen losmaken', ['Joost', 'Karim', 'Niels', 'Bas'], 'Gang, hout in de schuur', ''],
  ['Doeken en vloerkleed', ['Marit', 'Olga'], 'Zolder', 'Opvouwen, kleed oprollen'],
  ['Kleding', ['Yara'], 'Kledingzolder', 'Geleend apart hangen'],
  ['Licht en kabels', ['Pieter'], 'Techniekkast', 'Lampen eerst laten afkoelen'],
  ['Keuken en bar', ['Wim', 'Lotte'], '', 'Afwas, vuilnis naar buiten'],
  ['Zaal stofzuigen', [], '', 'Pas als het podium weg is'],
  ['Kleedkamers leeg en schoon', ['Hamza'], '', ''],
  ['Stoelen terugzetten', [ALL], 'Rijen van tien', ''],
  ['Vliegende keep', ['Nina'], 'Waar het nodig is', ''],
  ['Lampen uit en afsluiten', [REST], '', ''],
].map(([what, who, to, extra], id) => ({ id, what, who, to, extra, done: false }));
const people = ['Bas', 'Elke', 'Hamza', 'Joost', 'Karim', 'Lotte', 'Marit', 'Niels', 'Nina', 'Olga', 'Pieter', 'Sven', 'Wim', 'Yara'];
