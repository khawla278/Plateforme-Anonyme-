import { Injectable } from '@angular/core';
import { HttpClient, HttpParams } from '@angular/common/http';
import { Observable } from 'rxjs';
import { environment } from '../../environments/environment';

@Injectable({
  providedIn: 'root'
})
export class PostService {
  private apiUrl = `${environment.apiUrl}/posts`;

  constructor(private http: HttpClient) { }

  getPosts(userId?: number): Observable<any[]> {
    let params = new HttpParams();
    if (userId) {
      params = params.set('user_id', userId.toString());
    }
    return this.http.get<any[]>(this.apiUrl, { params });
  }

  deletePost(id: number): Observable<any> {
    return this.http.delete(`${this.apiUrl}/${id}`);
  }

  toggleLock(id: number): Observable<any> {
    return this.http.post(`${this.apiUrl}/${id}/toggle-lock`, {});
  }

  toggleHide(id: number): Observable<any> {
    return this.http.post(`${this.apiUrl}/${id}/toggle-hide`, {});
  }

  updatePost(id: number, data: any): Observable<any> {
    return this.http.put(`${this.apiUrl}/${id}`, data);
  }
  createPost(data: { titre: string; contenu: string; categorie_id: number; image: File | null },
           confirmPrivacy = false): Observable<any> {
  const fd = new FormData();
  fd.append('titre', data.titre);
  fd.append('contenu', data.contenu);
  fd.append('categorie_id', String(data.categorie_id));
  if (data.image) fd.append('image', data.image);
  if (confirmPrivacy) fd.append('confirm_privacy', '1');
  return this.http.post(this.apiUrl, fd);
}
}
