import io
import os
import pandas as pd
import pymysql
import copy
import matplotlib
matplotlib.use("Agg")
import matplotlib.pyplot as plt
from matplotlib.path import Path as _MplPath


def _safe_path_deepcopy(self, memo=None):
    cls = self.__class__
    result = cls.__new__(cls)
    if memo is not None:
        memo[id(self)] = result
    for k, v in self.__dict__.items():
        setattr(result, k, copy.deepcopy(v, memo))
    result._readonly = False
    return result


_MplPath.__deepcopy__ = _safe_path_deepcopy
import plotly.express as px
from dotenv import load_dotenv
from fastapi import FastAPI
from fastapi.middleware.cors import CORSMiddleware
from fastapi.responses import Response

load_dotenv()

app = FastAPI(title="SIMPEL Analytics Service", version="1.0.0")

app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],
    allow_methods=["*"],
    allow_headers=["*"],
)


def get_connection():
    return pymysql.connect(
        host=os.getenv("DB_HOST", "127.0.0.1"),
        port=int(os.getenv("DB_PORT", "3306")),
        user=os.getenv("DB_USER", "root"),
        password=os.getenv("DB_PASSWORD", ""),
        database=os.getenv("DB_NAME", "sistempelatihanyanglain_simpel"),
        cursorclass=pymysql.cursors.DictCursor,
    )


def fetch_df(query: str) -> pd.DataFrame:
    conn = get_connection()
    try:
        with conn.cursor() as cursor:
            cursor.execute(query)
            rows = cursor.fetchall()
        return pd.DataFrame(rows)
    finally:
        conn.close()


@app.get("/analytics/report")
def periodic_report():
    pelatihan_df = fetch_df("SELECT id_pelatihan, status, id_kejuruan FROM pelatihan")
    siswa_df = fetch_df("SELECT id_siswa, id_pelatihan FROM siswa")
    presensi_df = fetch_df("SELECT id, status FROM presensi")
    pendaftaran_df = fetch_df("SELECT id, status FROM pendaftaran")
    sertifikat_df = fetch_df("SELECT id, status FROM sertifikat")

    pelatihan_by_status = (
        pelatihan_df["status"].value_counts().to_dict() if not pelatihan_df.empty else {}
    )
    presensi_by_status = (
        presensi_df["status"].value_counts().to_dict() if not presensi_df.empty else {}
    )

    return {
        "ringkasan": {
            "total_pelatihan": int(len(pelatihan_df)),
            "total_siswa": int(len(siswa_df)),
            "total_pendaftaran": int(len(pendaftaran_df)),
            "total_sertifikat": int(len(sertifikat_df)),
        },
        "pelatihan_per_status": pelatihan_by_status,
        "presensi_per_status": presensi_by_status,
    }


@app.get("/analytics/charts/pelatihan.png")
def pelatihan_chart_png():
    df = fetch_df("SELECT status, COUNT(*) as total FROM pelatihan GROUP BY status")
    fig, ax = plt.subplots(figsize=(6, 3.6), dpi=130)
    if df.empty:
        ax.text(0.5, 0.5, "Belum ada data pelatihan", ha="center", va="center")
    else:
        ax.bar(df["status"], df["total"], color=["#2196F3", "#0D47A1", "#90CAF9"][: len(df)])
        ax.set_title("Distribusi Status Pelatihan", fontsize=12, fontweight="bold", color="#0D47A1")
        ax.set_ylabel("Jumlah Pelatihan")
        ax.grid(axis="y", linestyle="--", alpha=0.4)
    fig.subplots_adjust(left=0.14, right=0.96, top=0.86, bottom=0.16)
    buf = io.BytesIO()
    fig.savefig(buf, format="png")
    plt.close(fig)
    return Response(content=buf.getvalue(), media_type="image/png")


@app.get("/analytics/charts/presensi.json")
def presensi_chart_plotly():
    df = fetch_df("SELECT status, COUNT(*) as total FROM presensi GROUP BY status")
    if df.empty:
        df = pd.DataFrame([{"status": "Belum Ada Data", "total": 0}])
    fig = px.pie(
        df,
        names="status",
        values="total",
        title="Proporsi Presensi Peserta",
        color_discrete_sequence=["#2196F3", "#90CAF9", "#0D47A1", "#E3F2FD"],
    )
    return Response(content=fig.to_json(), media_type="application/json")
