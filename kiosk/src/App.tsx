import React, { useEffect, useRef } from 'react';
import { User } from 'lucide-react';
import gsap from 'gsap';

const App: React.FC = () => {
  const cardRef = useRef<HTMLDivElement>(null);
  const logoRef = useRef<HTMLDivElement>(null);
  const formRef = useRef<HTMLFormElement>(null);

  useEffect(() => {
    const tl = gsap.timeline({ defaults: { ease: 'power4.out', duration: 1 } });

    tl.fromTo(
      cardRef.current,
      { opacity: 0, y: 30 },
      { opacity: 1, y: 0, duration: 1.2, delay: 0.2 }
    )
    .from(logoRef.current, { 
      opacity: 0, 
      y: -15, 
      duration: 0.8 
    }, "-=0.8")
    .from(".reveal-item", {
      opacity: 0,
      y: 15,
      stagger: 0.1,
      duration: 0.8
    }, "-=0.6");
  }, []);

  return (
    <div className="relative w-full h-screen overflow-hidden flex items-center justify-center bg-[#0a0a0a] font-sans selection:bg-[#71B100]/30">
      {/* Background Video (Fallback to dark bg if fails) */}
      <video
        autoPlay
        loop
        muted
        playsInline
        className="absolute inset-0 w-full h-full object-cover grayscale opacity-20 pointer-events-none"
      >
        <source src="https://videos.pexels.com/video-files/4367445/4367445-hd_1920_1080_30fps.mp4" type="video/mp4" />
      </video>

      {/* Cinematic Overlay */}
      <div className="absolute inset-0 bg-[radial-gradient(circle_at_center,_transparent_0%,_rgba(0,0,0,0.6)_70%,_rgba(0,0,0,1)_100%)] pointer-events-none" />

      {/* Floating Card */}
      <div
        ref={cardRef}
        className="relative z-10 w-full max-w-[420px] mx-4 p-10 bg-[#222222]/40 backdrop-blur-3xl border border-white/10 rounded-[2.5rem] shadow-[0_40px_100px_-20px_rgba(0,0,0,0.9)]"
      >
        {/* Logo Section */}
        <div ref={logoRef} className="flex justify-center mb-10">
          <h1 className="text-5xl font-black tracking-tighter uppercase flex items-baseline select-none">
            <span className="text-white">PRO</span>
            <span className="text-[#71B100] ml-0.5">FIT</span>
          </h1>
        </div>

        {/* Welcome Section */}
        <div className="text-center mb-10 reveal-item">
          <h2 className="text-white text-2xl font-normal tracking-[0.2em] uppercase">Bienvenido</h2>
          <p className="text-white/40 text-sm mt-2 uppercase tracking-widest font-medium">
            Ingrese su DNI para continuar
          </p>
        </div>

        {/* Input & Button */}
        <form ref={formRef} className="space-y-6" onSubmit={(e) => e.preventDefault()}>
          <div className="reveal-item relative group">
            <span className="absolute left-5 top-1/2 -translate-y-1/2 text-white/20 group-focus-within:text-[#71B100] transition-colors duration-300">
              <User size={22} strokeWidth={1.5} />
            </span>
            <input
              type="text"
              placeholder="DNI"
              className="w-full bg-black/40 border-l-4 border-transparent focus:border-[#71B100] outline-none py-5 pl-14 pr-6 text-white text-xl font-medium rounded-r-2xl transition-all duration-300 placeholder:text-white/10"
            />
            <span className="absolute right-5 top-1/2 -translate-y-1/2 text-[10px] text-white/10 font-bold uppercase tracking-tighter pointer-events-none group-focus-within:opacity-0 transition-opacity">
              eg. 12345678
            </span>
          </div>

          <div className="reveal-item pt-2">
            <button className="w-full py-5 border-2 border-[#71B100] text-[#71B100] text-xl font-black rounded-2xl uppercase tracking-[0.15em] transition-all duration-500 hover:bg-[#71B100] hover:text-black hover:shadow-[0_0_30px_rgba(113,177,0,0.4)] active:scale-[0.98] cursor-pointer">
              Entrar
            </button>
          </div>
        </form>

        {/* Footer Accent */}
        <div className="reveal-item mt-12 flex justify-center space-x-1.5 items-center opacity-20">
          <div className="w-1 h-1 bg-white rounded-full" />
          <div className="w-10 h-1 bg-[#71B100] rounded-full" />
          <div className="w-1 h-1 bg-white rounded-full" />
        </div>
      </div>
    </div>
  );
};

export default App;
