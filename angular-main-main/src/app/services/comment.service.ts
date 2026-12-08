import { Injectable } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable } from 'rxjs';
import { environment } from '../../environments/environment';

@Injectable({
  providedIn: 'root'
})
export class CommentService {
  private apiUrl = `${environment.apiUrl}/comments`;

  constructor(private http: HttpClient) { }

  deleteComment(id: number): Observable<any> {
    return this.http.delete(`${this.apiUrl}/${id}`);
  }
  addComment(postId: number, contenu: string, confirmPrivacy = false): Observable<any> {
  return this.http.post(`${environment.apiUrl}/posts/${postId}/comments`,
    { contenu, ...(confirmPrivacy ? { confirm_privacy: 1 } : {}) });
}
}
