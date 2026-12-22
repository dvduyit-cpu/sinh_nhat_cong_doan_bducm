(() => {
  // Ten connected arrangements, synthesized locally. Only a short window of
  // notes is scheduled so stop, skip and tab suspension remain responsive.
  const bpm=132, stepDuration=60/bpm/2, sectionSteps=128;
  const tracks=['Happy Birthday · Party Remix','Sinh nhật · Future Bounce','Tuổi mới · Dance Remix','Happy Birthday · Festival Mix','Nến hồng · Tropical House','Niềm vui · Electro Pop','Điều ước · Sparkle Disco','Bạn và tôi · Birthday Bounce','Ngày rực rỡ · Future House','Đêm kỷ niệm · Finale'];
  const birthday=[['G4',.5],['G4',.5],['A4',1],['G4',1],['C5',1],['B4',2],['G4',.5],['G4',.5],['A4',1],['G4',1],['D5',1],['C5',2],['G4',.5],['G4',.5],['G5',1],['E5',1],['C5',1],['B4',1],['A4',2],['F5',.5],['F5',.5],['E5',1],['C5',1],['D5',1],['C5',2]];
  const dance=[['C5',.5],['E5',.5],['G5',1],['E5',.5],['D5',.5],['C5',1],['A4',.5],['C5',.5],['E5',1],['G5',.5],['E5',.5],['D5',1],['F5',.5],['A5',.5],['G5',1],['F5',.5],['E5',.5],['D5',1],['G4',.5],['B4',.5],['D5',1],['E5',.5],['D5',.5],['C5',1]];
  function sequence(notes) { let step=0;const map=new Map();for(const [note,beats] of notes){map.set(step,{note,beats});step+=beats*2;}return map; }
  const sparkle=[['E5',.5],['G5',.5],['C6',1],['B5',.5],['G5',.5],['E5',1],['D5',.5],['E5',.5],['G5',1],['A5',1],['G5',1],['F5',.5],['A5',.5],['C6',1],['A5',.5],['G5',.5],['F5',1],['E5',1],['D5',1],['C5',2]];
  const sunshine=[['C5',.5],['G5',.5],['E5',.5],['G5',.5],['A5',1],['G5',1],['E5',.5],['C5',.5],['D5',1],['E5',1],['G5',1],['A5',.5],['C6',.5],['A5',1],['F5',1],['E5',1],['D5',1],['G5',1],['C5',2]];
  const melodies=[birthday,birthday,dance,birthday,sunshine,dance,sparkle,sunshine,sparkle,birthday];
  function totalSteps(notes){return notes.reduce((sum,note)=>sum+note[1]*2,0);}
  const themes=melodies.map(sequence);
  const profiles=[0,0,0,5,0,2,0,5,2,7];
  const frequency=note=>{const match=/^([A-G])(#?)(\d)$/.exec(note);const pitch={C:0,D:2,E:4,F:5,G:7,A:9,B:11}[match[1]]+(match[2]?1:0);return 440*2**(((Number(match[3])+1)*12+pitch-69)/12);};
  class BirthdayMusic {
    static bpm=bpm;
    static duration=sectionSteps*tracks.length*stepDuration;
    static tracks=tracks;
    constructor(context,onTrack=()=>{}) {
      this.context=context;this.onTrack=onTrack;this.step=0;this.time=0;this.running=false;this.timer=null;this.section=-1;this.sources=new Set();
      this.master=context.createGain();this.master.gain.value=.34;
      this.compressor=context.createDynamicsCompressor();this.compressor.threshold.value=-18;this.compressor.ratio.value=4;
      this.master.connect(this.compressor);this.compressor.connect(context.destination);
      this.noise=context.createBuffer(1,Math.ceil(context.sampleRate*.18),context.sampleRate);
      const samples=this.noise.getChannelData(0);for(let i=0;i<samples.length;i++)samples[i]=Math.random()*2-1;
    }
    connect(source,gain,filter) {
      source.connect(filter||gain);if(filter)filter.connect(gain);gain.connect(this.master);this.sources.add(source);
      source.onended=()=>{source.disconnect();gain.disconnect();filter?.disconnect();this.sources.delete(source);};
    }
    tone(hz,time,duration,volume=.14,type='triangle',cutoff=0) {
      const oscillator=this.context.createOscillator(),gain=this.context.createGain();oscillator.type=type;oscillator.frequency.value=hz;
      gain.gain.setValueAtTime(.0001,time);gain.gain.exponentialRampToValueAtTime(volume,time+.012);gain.gain.exponentialRampToValueAtTime(.0001,time+duration);
      let filter;if(cutoff){filter=this.context.createBiquadFilter();filter.type='lowpass';filter.frequency.value=cutoff;}
      this.connect(oscillator,gain,filter);oscillator.start(time);oscillator.stop(time+duration+.02);
    }
    kick(time) {
      const oscillator=this.context.createOscillator(),gain=this.context.createGain();oscillator.frequency.setValueAtTime(165,time);oscillator.frequency.exponentialRampToValueAtTime(47,time+.12);
      gain.gain.setValueAtTime(.68,time);gain.gain.exponentialRampToValueAtTime(.0001,time+.2);
      this.connect(oscillator,gain);oscillator.start(time);oscillator.stop(time+.24);
    }
    percussion(time,kind) {
      const source=this.context.createBufferSource(),gain=this.context.createGain(),filter=this.context.createBiquadFilter();source.buffer=this.noise;
      filter.type='highpass';filter.frequency.value=kind==='snare'?1300:7200;
      gain.gain.setValueAtTime(kind==='snare'?.17:.055,time);gain.gain.exponentialRampToValueAtTime(.0001,time+(kind==='snare'?.15:.045));
      this.connect(source,gain,filter);source.start(time);source.stop(time+.17);
    }
    scheduleStep(step,time) {
      const section=Math.floor(step/sectionSteps)%tracks.length,local=step%sectionSteps;
      if(section!==this.section){this.section=section;this.onTrack(tracks[section],section);}
      const transpose=2**(profiles[section]/12);
      const beat=local/2,bar=Math.floor(beat/4),within=local%8;
      const progression=[[0,5,3,4],[0,3,5,4],[5,3,0,4]][section%3];
      const roots=[130.8128,146.8324,164.8138,174.6141,195.9977,220];
      const chord=progression[bar%progression.length],root=roots[chord]*transpose;
      const minor=chord===5||chord===1;
      const isBreak=local>=112&&local<120;
      if(!isBreak&&within%2===0) this.kick(time);
      if(within===2||within===6) {
        this.percussion(time,'snare');
        this.percussion(time+.018,'snare');
        this.tone(185,time,.08,.035,'triangle',1600);
      }
      this.percussion(time,'hat');
      if(section%2===1)this.percussion(time+stepDuration/2,'hat');
      if(local>=120){this.percussion(time,'snare');if(local>=124)this.percussion(time+stepDuration/2,'snare');}
      // Offbeat bass leaves room for the four-on-the-floor kick.
      if(!isBreak&&within%2===1){
        this.tone(root/2,time,stepDuration*.85,.27,section===4?'triangle':'sawtooth',section%3===0?750:1100);
        this.tone(root/4,time,stepDuration*.85,.17,'sine');
      }
      if(within%2===1){for(const ratio of [1,2**((minor?3:4)/12),2**(7/12)])this.tone(root*ratio,time,stepDuration*.65,.045,'sawtooth',2400);}
      if(section!==0){const arpeggio=[1,2**((minor?3:4)/12),2**(7/12),2];this.tone(root*2*arpeggio[local%4],time,stepDuration*.65,.035,'square',2800);}
      const note=themes[section].get(local%totalSteps(melodies[section]));
      if(note){
        const hz=frequency(note.note)*transpose,duration=note.beats*60/bpm*.8;
        this.tone(hz,time,duration,.1,section===4||section===6?'triangle':'sawtooth',4200);
        this.tone(hz*1.004,time,duration,.055,'sawtooth',3800);
        this.tone(hz*2,time,.15,.035,'triangle',5000);
        this.tone(hz,time+stepDuration*1.5,.16,.025,'triangle',2200);
      }
    }
    tick() {
      if(!this.running||this.context.state!=='running')return;
      while(this.time<this.context.currentTime+.13){this.scheduleStep(this.step,this.time);this.step++;this.time+=stepDuration;}
    }
    start() {if(this.running)return;this.running=true;this.time=this.context.currentTime+.07;this.tick();this.timer=setInterval(()=>this.tick(),25);}
    pause() {this.running=false;clearInterval(this.timer);this.timer=null;}
    silence() {for(const source of this.sources){try{source.stop();}catch{}}}
    next() {this.silence();this.step=(Math.floor(this.step/sectionSteps)+1)*sectionSteps;this.section=-1;this.time=this.context.currentTime+.05;this.tick();}
    select(index) {if(!Number.isInteger(index)||index<0||index>=tracks.length)return;this.silence();this.step=index*sectionSteps;this.section=-1;this.time=this.context.currentTime+.05;this.tick();}
    destroy() {this.pause();this.silence();this.master.disconnect();this.compressor.disconnect();}
  }
  window.BirthdayMusic=BirthdayMusic;
})();
