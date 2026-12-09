import { useMemo, useState } from "react";
import { Link } from "@inertiajs/react";
import { motion } from "framer-motion";
import { CheckCircle2, ChevronLeft, ExternalLink, Mail, MapPin, MessageCircle, Phone } from "lucide-react";
import Layout from "@/pages/layout";
import { DefaultHead } from "@/pages/components/layout/DefaultHead";
import { LazyLocationMap } from "@/pages/components/LazyLocationMap";
import { useLightMotion } from "@/hooks/useLightMotion";
import { safeHttpUrl } from "@/lib/safeUrl";
import { getVideoEmbedUrl } from "@/lib/videoEmbed";
import type { LaboratorioData, Tecnico } from "@/pages/academy/types";
import { LaboratoryGallery } from "@/pages/academy/laboratory/LaboratoryGallery";

interface LaboratoryPageProps {
  laboratory: LaboratorioData;
}

function present(value: string | null | undefined): value is string {
  return typeof value === "string" && value.trim() !== "";
}

function indexLabel(index: number): string {
  return String(index + 1).padStart(2, "0");
}

function atuacaoLabel(value: string): string {
  if (value === "reformas") return "Especialista em reformas e reparos de transmissões";
  if (value === "fluidos") return "Diagnóstico e trocas de fluídos";

  return "";
}

function placeLine(laboratory: LaboratorioData): string {
  return [laboratory.cidade, laboratory.estado, laboratory.pais].filter(present).join(", ");
}

function writtenAddress(laboratory: LaboratorioData): string {
  if (present(laboratory.endereco_completo)) {
    return laboratory.endereco_completo;
  }

  const street = [laboratory.logradouro, laboratory.numero].filter(present).join(", ");

  return [street, laboratory.bairro, laboratory.cidade, laboratory.estado, laboratory.pais]
    .filter(present)
    .join(", ");
}

function youtubeEmbed(url: string | null): string | null {
  if (!present(url)) {
    return null;
  }

  const embed = getVideoEmbedUrl(url);

  if (!embed || !embed.includes("youtube.com/embed")) {
    return null;
  }

  return embed;
}

function telHref(value: string): string {
  return `tel:${value.replace(/[^\d+]/g, "")}`;
}

function whatsappHref(value: string): string {
  return `https://wa.me/${value.replace(/\D/g, "")}`;
}

function PaletteRule() {
  return (
    <div className="h-1 overflow-hidden" aria-hidden>
      <div className="cab-lab-rule h-full w-[200%]" />
    </div>
  );
}

function SectionHeading({ title, kicker }: { title: string; kicker?: string }) {
  return (
    <div className="mb-8">
      {kicker && (
        <p className="mb-2 font-mono text-[11px] tracking-widest text-[#1D8F4B] uppercase">{kicker}</p>
      )}
      <h2 className="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">{title}</h2>
      <div className="relative mt-4 border-b border-slate-200">
        <span aria-hidden className="absolute -bottom-px left-0 h-0.5 w-14 bg-[#002B5A]" />
      </div>
    </div>
  );
}

function activityLines(value: string | null): string[] {
  if (!present(value)) {
    return [];
  }

  return value.split("\n").map((line) => line.trim()).filter(present);
}

function BackLink({ onDark = false }: { onDark?: boolean }) {
  return (
    <footer className={onDark ? "border-t border-white/10" : "border-t border-slate-200"}>
      <div className="mx-auto max-w-6xl px-4 py-8 sm:px-6">
        <Link
          href="/academia-cab#laboratorios"
          className={`inline-flex items-center gap-2 font-mono text-xs tracking-wider uppercase transition-colors hover:text-[#2EBE67] ${onDark ? "text-slate-300" : "text-slate-600"}`}
        >
          <ChevronLeft className="size-3.5" />
          Voltar aos laboratórios
        </Link>
      </div>
    </footer>
  );
}

function LaboratoryMedia({
  nome,
  embed,
  file,
}: {
  nome: string;
  embed: string | null;
  file: string;
}) {
  return (
    <div className="overflow-hidden border border-slate-200 bg-white p-2 shadow-xs">
      <div className="relative aspect-video w-full bg-black">
        {file !== "" ? (
          <video className="absolute inset-0 h-full w-full" controls preload="metadata" src={file} />
        ) : (
          <iframe
            className="absolute inset-0 h-full w-full"
            src={embed ?? undefined}
            title={`Vídeo de ${nome}`}
            loading="lazy"
            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
            allowFullScreen
          />
        )}
      </div>
    </div>
  );
}

function LaboratoryLogo({ src }: { src: string }) {
  const [failed, setFailed] = useState(false);

  if (failed) {
    return null;
  }

  return (
    <div className="flex h-28 w-44 items-center justify-center bg-white p-5 shadow-lg ring-1 ring-white/20">
      <img
        src={src}
        alt=""
        className="max-h-full max-w-full object-contain"
        onError={() => setFailed(true)}
      />
    </div>
  );
}

function SpecialistPortrait({ technician }: { technician: Tecnico }) {
  const [failed, setFailed] = useState(false);

  if (!present(technician.foto_url) || failed) {
    return (
      <div className="flex size-full items-center justify-center bg-[#002B5A] font-mono text-sm tracking-wider text-[#2EBE67] uppercase">
        {technician.nome.slice(0, 1)}
      </div>
    );
  }

  return (
    <img
      src={technician.foto_url}
      alt=""
      className="size-full object-cover"
      onError={() => setFailed(true)}
    />
  );
}

export default function LaboratoryPage({ laboratory }: LaboratoryPageProps) {
  const light = useLightMotion();
  const cambios = laboratory.cambios ?? [];
  const tecnicos = laboratory.tecnicos ?? [];
  const fotos = laboratory.fotos ?? [];
  const role = atuacaoLabel(laboratory.atuacao);
  const place = placeLine(laboratory);
  const address = writtenAddress(laboratory);
  const hasMap = laboratory.latitude !== null && laboratory.longitude !== null;
  const videoFile = present(laboratory.video_arquivo_url) ? safeHttpUrl(laboratory.video_arquivo_url) : "";
  const videoEmbed = useMemo(
    () => (videoFile === "" ? youtubeEmbed(laboratory.video_url) : null),
    [laboratory.video_url, videoFile],
  );
  const hasVideo = videoFile !== "" || videoEmbed !== null;
  const website = present(laboratory.site) ? safeHttpUrl(laboratory.site) : "";
  const hasContact = [laboratory.telefone, laboratory.whatsapp, laboratory.email, website].some(present);
  const hasClosing = hasContact || address !== "" || hasMap;

  return (
    <Layout>
      <DefaultHead
        title={`${laboratory.nome} | Laboratório CAB`}
        description={laboratory.descricao_curta || laboratory.descricao || laboratory.nome}
      />

      <article className="min-h-screen bg-slate-50 text-slate-900">
        <motion.header
          initial={light ? false : { opacity: 0, y: 12 }}
          animate={light ? undefined : { opacity: 1, y: 0 }}
          transition={light ? { duration: 0 } : { duration: 0.45, ease: [0.25, 0.4, 0.25, 1] }}
          className="relative bg-gradient-to-b from-[#001836] to-[#002B5A] text-white"
        >
          <div
            aria-hidden
            className="pointer-events-none absolute inset-0"
            style={{
              backgroundImage:
                "linear-gradient(rgba(255,255,255,0.03) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,0.03) 1px, transparent 1px)",
              backgroundSize: "48px 48px, 48px 48px",
            }}
          />
          <div className="relative mx-auto max-w-6xl px-4 pt-14 pb-14 sm:px-6 sm:pt-16 sm:pb-16">
            <Link
              href="/academia-cab#laboratorios"
              className="inline-flex items-center gap-2 font-mono text-xs tracking-wider text-slate-400 uppercase transition-colors hover:text-[#2EBE67]"
            >
              <ChevronLeft className="size-3.5" />
              Laboratórios CAB
            </Link>

            <div className="mt-10 flex flex-col gap-10 lg:flex-row lg:items-end lg:justify-between">
              <div className="max-w-3xl border-l-2 border-[#2EBE67] pl-6">
                <p className="font-mono text-xs tracking-wider text-[#FFE200]">
                  {role !== "" && <span>{role}</span>}
                  {role !== "" && place !== "" && <span className="uppercase">{"  ·  "}</span>}
                  {place !== "" && <span className="uppercase">{place}</span>}
                  {role === "" && place === "" && <span className="uppercase">{laboratory.slug}</span>}
                </p>
                <h1 className="mt-4 text-4xl font-bold tracking-tight text-white sm:text-6xl sm:leading-[0.98]">
                  {laboratory.nome}
                </h1>
                {present(laboratory.descricao_curta) && (
                  <p className="mt-6 max-w-2xl text-base leading-relaxed text-slate-300 sm:text-lg">
                    {laboratory.descricao_curta}
                  </p>
                )}
              </div>
              {present(laboratory.logo_url) && <LaboratoryLogo src={laboratory.logo_url} />}
            </div>

            <dl className="mt-12 grid border border-white/10 bg-[#00142C]/80 backdrop-blur-xs sm:grid-cols-2 lg:grid-cols-4">
              <div className="border-b border-white/10 px-4 py-3 sm:border-r lg:border-b-0">
                <dt className="font-mono text-[10px] tracking-wider text-slate-400 uppercase">Protocolo</dt>
                <dd className="mt-1 truncate font-mono text-xs tracking-wider text-white uppercase">{laboratory.slug}</dd>
              </div>
              <div className="border-b border-white/10 px-4 py-3 lg:border-r lg:border-b-0">
                <dt className="font-mono text-[10px] tracking-wider text-slate-400 uppercase">Atuação</dt>
                <dd className="mt-1 text-sm text-white">{role || "—"}</dd>
              </div>
              <div className="border-b border-white/10 px-4 py-3 sm:border-r sm:border-b-0">
                <dt className="font-mono text-[10px] tracking-wider text-slate-400 uppercase">Lugar</dt>
                <dd className="mt-1 text-sm text-white">{place || "—"}</dd>
              </div>
              <div className="px-4 py-3">
                <dt className="font-mono text-[10px] tracking-wider text-slate-400 uppercase">Coordenadas</dt>
                <dd className="mt-1 font-mono text-xs tracking-wider text-[#FFE200]">
                  {hasMap ? `${laboratory.latitude}, ${laboratory.longitude}` : "—"}
                </dd>
              </div>
            </dl>
          </div>
        </motion.header>
        <PaletteRule />

        <div className="bg-slate-50 text-slate-900">
          {(present(laboratory.descricao) || hasVideo) && (
            <section className="border-b border-slate-200/80 bg-white py-16 sm:py-20">
              <div className="mx-auto max-w-6xl px-4 sm:px-6">
                {hasVideo ? (
                  <div className="grid items-start gap-10 lg:grid-cols-12">
                    {present(laboratory.descricao) ? (
                      <div className="lg:col-span-7">
                        <SectionHeading title="Descrição" />
                        <p className="border-l-2 border-[#003B7A] pl-6 text-base leading-relaxed whitespace-pre-line text-slate-700 sm:text-lg">
                          {laboratory.descricao}
                        </p>
                      </div>
                    ) : (
                      <div className="lg:col-span-12">
                        <SectionHeading title="Vídeo institucional" />
                      </div>
                    )}
                    <div className={present(laboratory.descricao) ? "lg:col-span-5" : "lg:col-span-5 lg:col-start-1"}>
                      <LaboratoryMedia nome={laboratory.nome} embed={videoEmbed} file={videoFile} />
                    </div>
                  </div>
                ) : (
                  <div className="max-w-4xl">
                    <SectionHeading title="Descrição" />
                    <p className="border-l-2 border-[#003B7A] pl-6 text-base leading-relaxed whitespace-pre-line text-slate-700 sm:text-lg">
                      {laboratory.descricao}
                    </p>
                  </div>
                )}
              </div>
            </section>
          )}

          {cambios.length > 0 && (
            <section className="relative overflow-hidden bg-slate-100/75 py-16 sm:py-20">
              <div
                aria-hidden
                className="pointer-events-none absolute inset-0"
                style={{
                  backgroundImage: "radial-gradient(#cbd5e1 1px, transparent 1px)",
                  backgroundSize: "20px 20px",
                }}
              />
              <div className="relative mx-auto max-w-6xl px-4 sm:px-6">
                <SectionHeading kicker="01 // Escopo de bancada" title="Câmbios de bancada" />
                <ol className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                  {cambios.map((cambio, index) => (
                    <li
                      key={`${index}-${cambio}`}
                      className="relative overflow-hidden border border-slate-200/90 bg-white p-6 shadow-xs transition-all duration-300 motion-reduce:transition-none sm:p-7 md:hover:-translate-y-0.5 md:hover:border-[#2EBE67] md:hover:shadow-md motion-reduce:hover:translate-y-0"
                    >
                      <span
                        aria-hidden
                        className="pointer-events-none absolute -right-2 -bottom-4 font-mono text-7xl font-black text-slate-100/90 select-none"
                      >
                        {indexLabel(index)}
                      </span>
                      <span className="relative flex size-9 items-center justify-center bg-[#002B5A] font-mono text-xs font-bold text-[#2EBE67]">
                        {indexLabel(index)}
                      </span>
                      <p className="relative mt-5 text-2xl font-bold tracking-tight text-slate-900">{cambio}</p>
                    </li>
                  ))}
                </ol>
              </div>
            </section>
          )}

          {tecnicos.length > 0 && (
            <section className="border-y border-slate-200/80 bg-white py-16 sm:py-20">
              <div className="mx-auto max-w-6xl px-4 sm:px-6">
                <SectionHeading kicker="02 // Corpo técnico" title="Especialistas deste laboratório" />
                <ul className="grid gap-4 sm:grid-cols-2">
                  {tecnicos.map((tecnico) => {
                    const lines = activityLines(tecnico.atividades);

                    return (
                      <li
                        key={tecnico.id || tecnico.nome}
                        className="flex h-full flex-col overflow-hidden border border-slate-200 bg-white shadow-xs transition-all duration-300 hover:border-slate-300 hover:shadow-sm motion-reduce:transition-none"
                      >
                        <span aria-hidden className="h-1 w-full bg-gradient-to-r from-[#002B5A] via-[#2EBE67] to-[#FFE200]" />
                        <div className="flex flex-1 flex-col p-5">
                          <div className="flex items-start gap-4">
                            <div className="h-32 w-24 shrink-0 overflow-hidden border border-slate-200">
                              <SpecialistPortrait technician={tecnico} />
                            </div>
                            <div className="min-w-0">
                              <h3 className="text-xl font-bold tracking-tight text-slate-900">{tecnico.nome}</h3>
                              {present(tecnico.descricao_curta) && (
                                <p className="mt-2 text-sm leading-relaxed text-slate-600">{tecnico.descricao_curta}</p>
                              )}
                            </div>
                          </div>
                          {lines.length > 0 && (
                            <ul className="mt-4 space-y-2 border-t border-slate-200 pt-4">
                              {lines.map((line) => (
                                <li key={line} className="flex items-start gap-2 text-sm leading-relaxed text-slate-600">
                                  <CheckCircle2 className="mt-0.5 size-4 shrink-0 text-[#2EBE67]" />
                                  <span>{line}</span>
                                </li>
                              ))}
                            </ul>
                          )}
                        </div>
                      </li>
                    );
                  })}
                </ul>
              </div>
            </section>
          )}

          {fotos.length > 0 && (
            <section className="bg-slate-50 py-16 sm:py-20">
              <div className="mx-auto max-w-6xl px-4 sm:px-6">
                <SectionHeading kicker="03 // Acervo visual" title="Registro visual" />
                <LaboratoryGallery fotos={fotos} />
              </div>
            </section>
          )}
          {!hasClosing && <BackLink />}
        </div>

        {hasClosing && (
          <section className="bg-[#001B3A] text-white">
            <div className="mx-auto grid max-w-6xl gap-10 px-4 py-20 sm:px-6 lg:grid-cols-12 lg:items-stretch">
              <div className="lg:col-span-5">
                <h2 className="text-2xl font-bold tracking-tight text-white sm:text-3xl">Canal Técnico & Endereço</h2>
                {hasContact && (
                  <ul className="mt-8 space-y-5">
                    {present(laboratory.telefone) && (
                      <li>
                        <a href={telHref(laboratory.telefone)} className="flex items-start gap-3">
                          <Phone className="mt-0.5 size-4 text-white/70" />
                          <span>
                            <span className="block font-mono text-[10px] tracking-wider text-slate-400 uppercase">Telefone</span>
                            <span className="text-sm font-semibold text-white">{laboratory.telefone}</span>
                          </span>
                        </a>
                      </li>
                    )}
                    {present(laboratory.whatsapp) && (
                      <li>
                        <a href={whatsappHref(laboratory.whatsapp)} target="_blank" rel="noopener noreferrer" className="flex items-start gap-3">
                          <MessageCircle className="mt-0.5 size-4 text-[#2EBE67]" />
                          <span>
                            <span className="block font-mono text-[10px] tracking-wider text-slate-400 uppercase">WhatsApp</span>
                            <span className="text-sm font-semibold text-[#2EBE67]">{laboratory.whatsapp}</span>
                          </span>
                        </a>
                      </li>
                    )}
                    {present(laboratory.email) && (
                      <li>
                        <a href={`mailto:${laboratory.email}`} className="flex items-start gap-3">
                          <Mail className="mt-0.5 size-4 text-white/70" />
                          <span>
                            <span className="block font-mono text-[10px] tracking-wider text-slate-400 uppercase">E-mail</span>
                            <span className="text-sm font-semibold text-white">{laboratory.email}</span>
                          </span>
                        </a>
                      </li>
                    )}
                    {website !== "" && (
                      <li>
                        <a href={website} target="_blank" rel="noopener noreferrer" className="flex items-start gap-3">
                          <ExternalLink className="mt-0.5 size-4 text-white/70" />
                          <span>
                            <span className="block font-mono text-[10px] tracking-wider text-slate-400 uppercase">Site</span>
                            <span className="text-sm font-semibold text-white">Abrir site</span>
                          </span>
                        </a>
                      </li>
                    )}
                  </ul>
                )}
                {(address !== "" || hasMap) && (
                  <div className={hasContact ? "mt-10 border-t border-white/10 pt-8" : "mt-8"}>
                    {address !== "" && (
                      <div className="flex items-start gap-3">
                        <MapPin className="mt-0.5 size-4 shrink-0 text-[#2EBE67]" />
                        <div>
                          <p className="text-base font-semibold leading-snug text-white">{address}</p>
                          {hasMap && (
                            <p className="mt-2 font-mono text-xs tracking-wider text-slate-400 uppercase">
                              {laboratory.latitude}, {laboratory.longitude}
                            </p>
                          )}
                        </div>
                      </div>
                    )}
                    {address === "" && hasMap && (
                      <p className="font-mono text-xs tracking-wider text-slate-400 uppercase">
                        {laboratory.latitude}, {laboratory.longitude}
                      </p>
                    )}
                  </div>
                )}
              </div>
              {hasMap && (
                <div className="relative min-h-80 lg:col-span-7">
                  <LazyLocationMap
                    latitude={laboratory.latitude}
                    longitude={laboratory.longitude}
                    title={`Mapa de ${laboratory.nome}`}
                    className="h-full min-h-80 overflow-hidden border border-white/15 lg:absolute lg:inset-0"
                  />
                </div>
              )}
            </div>
            <BackLink onDark />
          </section>
        )}
        <PaletteRule />
      </article>
    </Layout>
  );
}
